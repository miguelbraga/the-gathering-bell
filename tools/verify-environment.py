"""Report environment diagnostics without running the regression suites."""
import sys

# Reject a missing -B before importing the local module can create __pycache__.
if __name__ == "__main__" and not sys.dont_write_bytecode:
    print("[ERROR] Invoke python -X utf8 -B.")
    sys.exit(2)

from check_environment import diagnose, exit_code, parser


def main():
    args = parser().parse_args()
    print(f"Profile: {args.profile} | Suites: {', '.join(args.suite or ['all'])}")
    try:
        results = list(diagnose(args))
    except KeyboardInterrupt:
        print("[ERROR] Environment verification interrupted.")
        return 130
    except ValueError as exc:
        print(f"[ERROR] Configuration: {exc}")
        return 2
    except (OSError, RuntimeError):
        print("[ERROR] Cannot inspect environment. Check paths and permissions.")
        return 4
    for item in results:
        print(f"[{item.level}] {item.name}: {item.detail}")
    return exit_code(results)


if __name__ == "__main__":
    sys.exit(main())
