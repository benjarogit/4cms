# Playback samples / Wiedergabebeispiele

## English

These local samples use original geometric drawings and synthesized notes. Each JPEG shares its base name with its media file.

- `tone.wav` plays three soft notes over 3 seconds. Mono PCM, signed 16-bit, 22,050 Hz. The 560 × 560 poster shows the amplitude of the recording.
- `tone.mp3` encodes the same notes as mono MP3 and shares the WAV artwork.
- `wide.mov` shows a sun moving over water at 640 × 360. The first frame supplies the 560 × 315 poster.
- `tall.mov` shows two orbiting dots at 360 × 640. The first frame supplies the 315 × 560 poster.

Both silent MOV clips contain four seconds of H.264 Constrained Baseline video, 20 frames per second, YUV 4:2:0. Playback depends on browser support for the container and codec.

Run `python3 -B dev/demo-gallery/playback/generate.py` from the checkout to rebuild in a temporary directory, decode the streams, verify the dimensions, durations and 80 distinct frames per video, and compare all seven files byte for byte. Use `--write` to replace the samples deliberately. Generation requires Python, Pillow, FFmpeg with libx264 and libmp3lame, and ffprobe. Encoder versions can change the output bytes.

The repeat check passed with Python 3.14.10, Pillow 13.0.0 and FFmpeg n9.1. Browser playback needs a separate check.

## Deutsch

Die lokalen Beispiele bestehen aus eigenen geometrischen Zeichnungen und synthetisch erzeugten Tönen. Jedes JPEG trägt den Basisnamen der zugehörigen Mediendatei.

- `tone.wav` spielt in drei Sekunden drei leise Töne. Mono-PCM mit 16 Bit und 22.050 Hz. Die quadratische Vorschau mit 560 × 560 Pixeln zeigt die Amplitude der Aufnahme.
- `tone.mp3` enthält dieselben Töne als Mono-MP3 und nutzt die WAV-Vorschau.
- `wide.mov` zeigt eine Sonne, die sich über Wasser bewegt, mit 640 × 360 Pixeln. Das erste Bild dient als Vorschau mit 560 × 315 Pixeln.
- `tall.mov` zeigt zwei kreisende Punkte mit 360 × 640 Pixeln. Das erste Bild dient als Vorschau mit 315 × 560 Pixeln.

Beide stummen MOV-Clips enthalten vier Sekunden H.264-Video im Profil Constrained Baseline mit 20 Bildern pro Sekunde und YUV 4:2:0. Die Wiedergabe hängt davon ab, ob der Browser Container und Codec unterstützt.

Im Projektverzeichnis erzeugt `python3 -B dev/demo-gallery/playback/generate.py` die Beispiele in einem temporären Ordner, dekodiert die Medien, prüft Maße, Laufzeiten und 80 unterschiedliche Bilder je Video und vergleicht alle sieben Dateien byteweise. Mit `--write` lassen sich die Beispiele gezielt ersetzen. Die Erzeugung benötigt Python, Pillow, FFmpeg mit libx264 und libmp3lame sowie ffprobe. Andere Encoder-Versionen können abweichende Bytes erzeugen.

Die Wiederholungsprüfung war mit Python 3.14.10, Pillow 13.0.0 und FFmpeg n9.1 erfolgreich. Die Browserwiedergabe ist separat zu prüfen.
