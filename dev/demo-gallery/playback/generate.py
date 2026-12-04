"""Build or verify the local gallery playback samples."""

import argparse
import json
import math
from pathlib import Path
import struct
import subprocess
import tempfile
import wave

from PIL import Image, ImageDraw


ROOT = Path(__file__).resolve().parent
FPS = 20
FRAMES = 80
RATE = 22050
VIDEOS = {"wide": (640, 360), "tall": (360, 640)}


def circle(draw, x, y, radius, color):
    draw.ellipse((x - radius, y - radius, x + radius, y + radius), fill=color)


def frame(name, index):
    width, height = VIDEOS[name]
    image = Image.new("RGB", (width * 2, height * 2), "#17293F")
    draw = ImageDraw.Draw(image)
    phase = math.tau * index / FRAMES
    if name == "wide":
        # A low sun follows a closed path behind two banks of hills.
        x = 816 + 164 * math.sin(phase)
        circle(draw, x, 200 - 42 * math.cos(phase), 93, "#FFD487")
        draw.polygon([(0, 435), (0, 280), (225, 112), (506, 331), (638, 248),
                      (885, 416), (1100, 205), (1280, 320), (1280, 435)], fill="#526988")
        draw.polygon([(0, 157), (448, 435), (0, 435)], fill="#293F59")
        draw.rectangle((0, 435, 1280, 720), fill="#397578")
        for row, half in enumerate((78, 42, 58, 28, 12)):
            center = x + 14 * math.sin(phase + row)
            y = 456 + row * 35
            draw.rectangle((center - half, y, center + half, y + 7), fill="#FFD487")
        draw.polygon([(675, 720), (1280, 484), (1280, 720)], fill="#112338")
    else:
        # Offset rings and satellites distinguish portrait playback from rotation metadata.
        draw.rectangle((0, 0, 720, 1280), fill="#F4E7CC")
        draw.rounded_rectangle((72, 82, 648, 1198), radius=288, fill="#223850")
        for y, radius, color in ((486, 194, "#F78261"), (794, 152, "#7BCCBA")):
            draw.ellipse((360 - radius, y - radius, 360 + radius, y + radius),
                         outline="#F4E7CC", width=4)
            circle(draw, 360, y, radius * .52, color)
            angle = phase if y == 486 else math.pi - phase
            circle(draw, 360 + radius * math.cos(angle), y + radius * math.sin(angle),
                   32, "#FFD487")
    return image.resize((width, height), Image.Resampling.LANCZOS)


def audio(folder):
    # Three softly enveloped notes, with a short gap after each release.
    samples = []
    for frequency in (261.6256, 329.6276, 391.9954):
        for index in range(RATE):
            t = index / RATE
            envelope = math.sin(math.pi * min(t / .9, 1)) ** 2
            samples.append(round(4400 * envelope * math.sin(math.tau * frequency * t)))
    with wave.open(str(folder / "tone.wav"), "wb") as stream:
        stream.setparams((1, 2, RATE, len(samples), "NONE", ""))
        stream.writeframes(struct.pack(f"<{len(samples)}h", *samples))
    subprocess.run([
        "ffmpeg", "-v", "error", "-i", str(folder / "tone.wav"), "-map_metadata", "-1",
        "-c:a", "libmp3lame", "-b:a", "64k", "-write_xing", "0", "-id3v2_version", "0",
        str(folder / "tone.mp3"),
    ], check=True)

    image = Image.new("RGB", (560, 560), "#17293F")
    draw = ImageDraw.Draw(image)
    for column in range(60):
        start = column * len(samples) // 60
        peak = max(map(abs, samples[start:start + len(samples) // 60]))
        half = 3 + peak // 29
        x = 41 + 8 * column
        color = ("#7BCCBA", "#FFD487", "#F78261")[column // 20]
        draw.rounded_rectangle((x, 280 - half, x + 4, 280 + half), radius=2, fill=color)
    image.save(folder / "tone.jpg", quality=92, subsampling=0)


def video(folder, name, width, height):
    poster = frame(name, 0)
    poster.thumbnail((560, 560), Image.Resampling.LANCZOS)
    poster.save(folder / f"{name}.jpg", quality=92, subsampling=0)
    command = [
        "ffmpeg", "-v", "error", "-f", "rawvideo", "-pix_fmt", "rgb24", "-s", f"{width}x{height}",
        "-r", str(FPS), "-i", "pipe:0", "-an", "-c:v", "libx264", "-threads", "1",
        "-profile:v", "baseline", "-pix_fmt", "yuv420p", "-crf", "22",
        "-fflags", "+bitexact", "-flags:v", "+bitexact", "-movflags", "+faststart",
        str(folder / f"{name}.mov"),
    ]
    with subprocess.Popen(command, stdin=subprocess.PIPE) as encoder:
        for index in range(FRAMES):
            encoder.stdin.write(frame(name, index).tobytes())
    if encoder.returncode:
        raise subprocess.CalledProcessError(encoder.returncode, command)


def verify(path):
    if path.suffix == ".jpg":
        with Image.open(path) as image:
            image.load()
            expected = {"wide": (560, 315), "tall": (315, 560), "tone": (560, 560)}
            if image.format != "JPEG" or image.size != expected[path.stem]:
                raise ValueError(f"Unexpected poster format or size in {path.name}")
        return
    result = subprocess.check_output(["ffprobe", "-v", "error", "-show_streams", "-of", "json", str(path)])
    stream, = json.loads(result)["streams"]
    if path.suffix == ".wav":
        valid = (stream["codec_name"] == "pcm_s16le" and int(stream["sample_rate"]) == RATE
                 and stream["channels"] == 1 and float(stream["duration"]) == 3)
    elif path.suffix == ".mp3":
        valid = (stream["codec_name"] == "mp3" and int(stream["sample_rate"]) == RATE
                 and stream["channels"] == 1 and 3 <= float(stream["duration"]) <= 3.1)
    else:
        valid = (stream["codec_name"] == "h264" and stream["pix_fmt"] == "yuv420p"
                 and (stream["width"], stream["height"]) == VIDEOS[path.stem]
                 and int(stream["nb_frames"]) == FRAMES and float(stream["duration"]) == FRAMES / FPS)
    if not valid:
        raise ValueError(f"Unexpected stream in {path.name}")
    decoded = subprocess.check_output(
        ["ffmpeg", "-v", "error", "-xerror", "-i", str(path), "-f", "framehash", "-"], text=True
    )
    if path.suffix == ".mov":
        hashes = {line.rsplit(",", 1)[-1] for line in decoded.splitlines() if not line.startswith("#")}
        if len(hashes) != FRAMES:
            raise ValueError(f"Expected {FRAMES} distinct decoded frames in {path.name}")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--write", action="store_true", help="Replace the sample files after validation.")
    args = parser.parse_args()
    with tempfile.TemporaryDirectory(prefix=".playback-", dir=ROOT) as directory:
        folder = Path(directory)
        audio(folder)
        for name, dimensions in VIDEOS.items():
            video(folder, name, *dimensions)
        files = sorted(folder.iterdir())
        for path in files:
            verify(path)
        for path in files:
            target = ROOT / path.name
            if args.write:
                path.replace(target)
            elif target.read_bytes() != path.read_bytes():
                raise SystemExit(f"Generated bytes differ for {target.name}")
            print(target.name, target.stat().st_size, "bytes")


if __name__ == "__main__":
    main()
