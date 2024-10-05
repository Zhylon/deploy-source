#!/usr/bin/env bash
#
# All assets have to be served by the application itself. Fails if the views or the built assets
# contain a URL of a foreign host. The listed hosts only appear in texts, comments and namespaces.
#
set -euo pipefail

allowed='www\.w3\.org|(icons\.)?getbootstrap\.com|popper\.js\.org|github\.com|vuejs\.org'

if [ ! -d public/build ]; then
    echo 'Run "npm run build" first.'
    exit 1
fi

# Protocol relative URLs are only searched in attributes, "//" also starts a comment.
found=$(
    { grep -rnoE 'https?://[a-zA-Z0-9.-]+' public/build resources || true; } | grep -vE "https?://($allowed)$" || true
    grep -rnoE '(src|href)=.//[a-zA-Z0-9.-]+|url\(.?//[a-zA-Z0-9.-]+' public/build resources || true
    grep -rnoE '(src=.|url\(.?|@import .)https?://[a-zA-Z0-9.-]+' public/build resources || true
)

if [ -n "$found" ]; then
    echo "$found"
    echo 'Assets of foreign hosts are not allowed.'
    exit 1
fi

echo 'No assets of foreign hosts found.'
