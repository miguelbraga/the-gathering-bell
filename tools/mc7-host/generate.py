"""Create synthetic Google Calendar import fixtures outside the repository."""
import argparse
from datetime import date, datetime, timedelta, timezone
from pathlib import Path
from uuid import uuid4


def build(start, run):
    stamp = datetime.now(timezone.utc).strftime("%Y%m%dT%H%M%SZ")
    files = {}
    for source in range(1, 11):
        lines = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//TGB//MC7 C//EN"]
        for index in range(500):
            slot = datetime.combine(start, datetime.min.time()) + timedelta(
                days=index // 10, hours=8 + index % 10, minutes=source)
            label = f"MC7-{run}-{source:02d}-{index+1:03d}"
            lines.extend([
                "BEGIN:VEVENT", f"UID:{label}@example.invalid", f"DTSTAMP:{stamp}",
                f"DTSTART:{slot:%Y%m%dT%H%M%SZ}",
                f"DTEND:{slot + timedelta(minutes=45):%Y%m%dT%H%M%SZ}",
                f"SUMMARY:{label} Synthetic workshop session",
                f"LOCATION:Test building {source:02d} - Room {index % 12 + 1:02d}",
                "END:VEVENT",
            ])
        files[f"MC7-C-{source:02d}.ics"] = "\r\n".join(lines + ["END:VCALENDAR", ""])
    return files


def validate(files, start):
    if len(files) != 10:
        raise ValueError("Expected ten calendars")
    seen = {key: set() for key in ("UID", "SUMMARY")}
    for content in files.values():
        lines = content.splitlines()
        if lines.count("BEGIN:VEVENT") != 500 or lines.count("END:VEVENT") != 500:
            raise ValueError("Expected 500 events per calendar")
        for key in (*seen, "DTSTART", "DTEND"):
            values = [line.partition(":")[2] for line in lines if line.startswith(key + ":")]
            if len(values) != 500:
                raise ValueError(f"Incorrect {key} count")
            if key in seen:
                for value in values:
                    if not value or value in seen[key]:
                        raise ValueError(f"Duplicate or empty {key}")
                    seen[key].add(value)
            elif any(not start <= datetime.strptime(v, "%Y%m%dT%H%M%SZ").date()
                     < start + timedelta(days=50) for v in values):
                raise ValueError("Event outside test window")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("start", type=date.fromisoformat)
    parser.add_argument("output", type=Path, help="New directory outside the repository")
    args = parser.parse_args()
    if args.start <= datetime.now(timezone.utc).date():
        parser.error("Choose a future date after the last planned test")
    target = args.output.resolve()
    if target.is_relative_to(Path(__file__).resolve().parents[2]):
        parser.error("Use a directory outside the repository")
    run = uuid4().hex[:12]
    files = build(args.start, run)
    validate(files, args.start)
    target.mkdir(mode=0o700)
    for name, content in files.items():
        (target / name).write_bytes(content.encode("ascii"))
    print(f"MC7-{run} | 10 x 500 | start={args.start} end={args.start + timedelta(days=50)}")


if __name__ == "__main__":
    main()
