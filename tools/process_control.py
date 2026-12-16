"""Run a command with an execution deadline and bounded process cleanup."""

from contextlib import contextmanager
import math
import operator
import os
import signal
import struct
import subprocess
import sys
import tempfile
import time

CLEANUP_TIMEOUT = 5
POLL_INTERVAL = 0.25
GATE = (
    "import sys,subprocess; "
    "sys.exit(subprocess.call(sys.argv[1:],stdin=subprocess.DEVNULL) "
    "if sys.stdin.buffer.read(1)==b'1' else 4)"
)


def cleanup_note(error):
    return " (process cleanup also failed)" if getattr(error, "cleanup_failed", False) else ""


def windows_handle(process):
    try:
        handle = operator.index(process._handle)
    except (AttributeError, TypeError, ValueError, OverflowError) as exc:
        raise OSError("CPython process handle is unavailable or incompatible") from exc
    if not 0 < handle < (1 << (8 * struct.calcsize("P"))) - 1:
        raise OSError("CPython process handle is invalid")
    return handle


def windows_kernel():
    if sys.implementation.name != "cpython":
        raise OSError("Windows process supervision requires CPython")
    import ctypes
    from ctypes import wintypes

    try:
        kernel = ctypes.WinDLL("kernel32", use_last_error=True)
        kernel.CreateJobObjectW.argtypes = [ctypes.c_void_p, wintypes.LPCWSTR]
        kernel.CreateJobObjectW.restype = wintypes.HANDLE
        kernel.AssignProcessToJobObject.argtypes = [wintypes.HANDLE, wintypes.HANDLE]
        kernel.TerminateJobObject.argtypes = [wintypes.HANDLE, wintypes.UINT]
        kernel.CloseHandle.argtypes = [wintypes.HANDLE]
    except AttributeError as exc:
        raise OSError("Windows Job Object APIs are unavailable") from exc
    return kernel


def require_posix_wait():
    if (not callable(getattr(os, "waitid", None))
            or any(not hasattr(os, flag) for flag in ("P_PID", "WEXITED", "WNOHANG", "WNOWAIT"))):
        raise OSError("POSIX process supervision requires waitid with WNOWAIT")
    if signal.getsignal(signal.SIGCHLD) != signal.SIG_DFL:
        raise OSError("POSIX process supervision requires the default SIGCHLD disposition")


def posix_wait_flags():
    return os.WEXITED | os.WNOHANG | os.WNOWAIT


def preflight_posix_wait():
    require_posix_wait()
    try:
        # Our own PID cannot identify one of our children. This exercises the
        # kernel interface without launching a child or collecting one.
        os.waitid(os.P_PID, os.getpid(), posix_wait_flags())
    except ChildProcessError:
        return
    raise OSError("POSIX waitid did not reject a non-child PID")


def observe_posix_leader(process):
    """Observe exit without releasing the PID reserved by our child."""
    require_posix_wait()
    if process.returncode is not None:
        raise OSError("POSIX group leader was already reaped")
    try:
        # A None result means this is still our child and has not exited.
        return os.waitid(os.P_PID, process.pid, posix_wait_flags())
    except ChildProcessError as exc:
        raise OSError("POSIX group leader is no longer an identifiable child") from exc


def cleanup(process, kernel, job, assigned):
    """Attempt each independent cleanup operation, even if an earlier one fails."""
    errors = []

    def attempt(action):
        try:
            action()
        except (OSError, ValueError, subprocess.TimeoutExpired, KeyboardInterrupt) as exc:
            errors.append(exc)

    if process is not None:
        if kernel is None:
            def kill_group():
                # Reconfirm ownership even following a timeout, interruption or
                # a failed observation. Never signal after a failed check.
                observe_posix_leader(process)
                try:
                    os.killpg(process.pid, signal.SIGKILL)
                except ProcessLookupError:
                    pass
            attempt(kill_group)
        elif assigned:
            def terminate_job():
                if not kernel.TerminateJobObject(job, 1):
                    raise OSError("Could not terminate the Windows Job Object")
            attempt(terminate_job)
        else:
            attempt(process.kill)
        if process.stdin is not None:
            attempt(process.stdin.close)
        attempt(lambda: process.wait(timeout=CLEANUP_TIMEOUT))
    if job:
        def close_job():
            if not kernel.CloseHandle(job):
                raise OSError("Could not close the Windows Job Object")
        attempt(close_job)
    if errors:
        if any(isinstance(error, KeyboardInterrupt) for error in errors):
            raise KeyboardInterrupt
        raise OSError("Process cleanup failed") from errors[0]


@contextmanager
def process_group(command, options):
    process = kernel = job = failure = None
    assigned = False
    try:
        if os.name == "nt":
            kernel = windows_kernel()
            job = kernel.CreateJobObjectW(None, None)
            if not job:
                raise OSError("Could not create a Windows Job Object")
            process = subprocess.Popen(
                [sys.executable, "-I", "-S", "-X", "utf8", "-B", "-c", GATE, *command],
                stdin=subprocess.PIPE, bufsize=0,
                creationflags=subprocess.CREATE_NEW_PROCESS_GROUP, **options)
            assigned = bool(kernel.AssignProcessToJobObject(job, windows_handle(process)))
            if not assigned:
                raise OSError("Could not assign the gated process to its Windows Job Object")
            process.stdin.write(b"1")
            process.stdin.close()
        elif os.name == "posix":
            preflight_posix_wait()
            process = subprocess.Popen(command, start_new_session=True, **options)
        else:
            raise OSError("Process supervision is unavailable on this platform")
        yield process
    except BaseException as exc:
        failure = exc
        raise
    finally:
        try:
            cleanup(process, kernel, job, assigned)
        except (OSError, KeyboardInterrupt):
            if failure is None:
                raise
            failure.cleanup_failed = True


def run_process(command, timeout, *, cwd, child_env=None):
    if not math.isfinite(timeout) or timeout <= 0:
        raise ValueError("A finite positive execution timeout is required")
    deadline = time.monotonic() + timeout
    # Regular files avoid pipe readers waiting for unrelated or detached processes.
    with tempfile.TemporaryFile() as stdout, tempfile.TemporaryFile() as stderr:
        options = dict(cwd=cwd, env=child_env, stdout=stdout, stderr=stderr)
        with process_group(command, options) as process:
            while True:
                left = deadline - time.monotonic()
                if left <= 0:
                    raise subprocess.TimeoutExpired(command, timeout)
                if os.name == "posix":
                    if observe_posix_leader(process) is not None:
                        break
                    time.sleep(min(POLL_INTERVAL, left))
                else:
                    try:
                        process.wait(timeout=min(POLL_INTERVAL, left))
                        break
                    except subprocess.TimeoutExpired:
                        continue
        def read_output(stream):
            size = os.fstat(stream.fileno()).st_size
            stream.seek(0)
            return stream.read(size).decode("utf-8", "replace")
        return process.returncode, read_output(stdout), read_output(stderr)
