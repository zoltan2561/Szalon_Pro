#!/usr/bin/env bash
set -euo pipefail

# Each listed Hostinger document root points at the shared Laravel checkout.
mode=${1:---check}
[[ $# -le 1 && ( "$mode" == --check || "$mode" == --restore-missing ) ]] || exit 2
cd -- "$(dirname -- "$0")/.."
[[ "$(pwd -P)" == "$(git rev-parse --show-toplevel)" ]] || exit 1
declare -a missing=()
declare -A registered=()
while IFS= read -r host || [[ -n "$host" ]]; do
    [[ "$host" =~ ^([a-z][a-z0-9]*(-[a-z0-9]+)*)\.szalon\.pro$ ]] || { echo "Invalid subdomain in manifest: $host" >&2; exit 1; }
    slug=${BASH_REMATCH[1]}
    [[ -z "${registered[$slug]+listed}" ]] || { echo "Duplicate subdomain: $host" >&2; exit 1; }
    registered[$slug]=1
    if [[ -L "$slug" && "$(readlink -- "$slug")" == . ]]; then
        continue
    fi
    if [[ -L "$slug" || -e "$slug" || -n "$(git ls-files -- "$slug")" ]]; then
        echo "Conflicting document root: $host" >&2
        exit 1
    fi
    missing+=("$slug")
done < scripts/hostinger-subdomains.txt
for entry in *; do
    if [[ -L "$entry" && "$(readlink -- "$entry")" == . && -z "${registered[$entry]+listed}" ]]; then
        echo "Add the active document root to the Git manifest: $entry" >&2
        exit 1
    fi
done
for slug in "${missing[@]}"; do
    if [[ "$mode" == --check ]]; then
        echo "Missing document root: $slug.szalon.pro" >&2
        exit 1
    fi
    ln -sT -- . "$slug"
    printf 'Restored %s.szalon.pro -> .\n' "$slug"
done
