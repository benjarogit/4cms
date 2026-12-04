#!/usr/bin/env bash
# Compare the editable vector series with the shipped demo JPEGs without writing files.
set -euo pipefail
cd "$(dirname "$0")"
for source in artwork/*.svg review/artwork/*.svg; do
    prefix=${source%artwork/*}
    name=$(basename "$source" .svg)
    for folder in media thumbnails; do
        size=1024
        if [[ $folder == thumbnails ]]; then size=560; fi
        rsvg-convert --keep-aspect-ratio --width "$size" --height "$size" "$source" |
            magick png:- -strip -sampling-factor 4:4:4 -quality 92 jpg:- |
            cmp - "${prefix}$folder/$name.jpg"
    done
    printf 'Verified %s\n' "$name"
done
