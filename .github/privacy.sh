#!/usr/bin/env bash
# Run from the repository root. Do not print findings to public Actions logs.
set -euo pipefail
scanner=gitleaks
if [[ ${GITHUB_ACTIONS:-} == true ]]; then
    # GitHub-hosted ubuntu-latest (x64). Recheck the archive before each use.
    archive="$RUNNER_TEMP/gitleaks-8.30.1.tar.gz"
    if [[ ! -f "$archive" ]]; then
        curl -fsSL --retry 3 --max-time 90 -o "$archive" \
            https://github.com/gitleaks/gitleaks/releases/download/v8.30.1/gitleaks_8.30.1_linux_x64.tar.gz
    fi
    echo "551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb  $archive" | sha256sum -c -
    bin=$(mktemp -d)
    tar -xzf "$archive" -C "$bin" gitleaks
    scanner="$bin/gitleaks"
fi

scan() {
    "$scanner" "$@" --config .github/privacy.toml --redact=100 --no-banner \
        --max-archive-depth=4 --max-decode-depth=4 --ignore-gitleaks-allow \
        --gitleaks-ignore-path /dev/null --exit-code 23 >/dev/null 2>&1 || {
        status=$?
        if [[ $status == 23 ]]; then
            echo "Sensitive data detected ($1). Inspect locally, never post values in CI." >&2
        else
            echo "Privacy scan failed ($1, exit $status)." >&2
        fi
        exit "$status"
    }
}

case "${1:-}" in
    source)
        [[ $(git rev-parse --is-shallow-repository) == false ]] || { echo "Full history required"; exit 1; }
        scan git --log-opts='--full-history HEAD'
        git log --format=%B HEAD | scan stdin
        scan dir .
        ;;
    package)
        # Scan actual archives plus generated metadata, including the release SBOM.
        for zip in dist/*.zip; do unzip -tqq "$zip" >/dev/null 2>&1 || exit 1; done
        scan dir dist
        scan dir docs
        ;;
    *) echo "Usage: bash .github/privacy.sh source|package" >&2; exit 2 ;;
esac
echo "Privacy scan passed ($1)."
