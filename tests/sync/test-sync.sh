#!/usr/bin/env bash
#
# Exercise bin/sync-shelter-profile.sh against a throwaway plugin, using this
# checkout as the source, the way a plugin uses a release.
#
# Run with: composer test:sync (or bash tests/sync/test-sync.sh).

set -euo pipefail

HERE="$(cd "$(dirname "$0")/../.." && pwd)"
SCRIPT="${HERE}/bin/sync-shelter-profile.sh"
VERSION="$(sed -n "s/^[[:space:]]*public const VERSION = '\([0-9.]*\)';.*/\1/p" "${HERE}/src/class-shelterkit-profile.php")"

work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

pass=0
fail() {
  echo "FAIL: $*" >&2
  exit 1
}
ok() {
  pass=$((pass + 1))
  echo "ok - $*"
}

# A plugin the way the family writes them: the main file named for the
# repository, not the slug, so nothing may be derived from the folder name.
plugin="${work}/some-repository-name"
mkdir -p "${plugin}/bin"
cp "$SCRIPT" "${plugin}/bin/"
cat > "${plugin}/some-repository-name.php" <<'PHP'
<?php
/**
 * Plugin Name: Example Shelter Plugin
 * Text Domain: example-shelter
 */

require_once __DIR__ . '/includes/shelterkit/class-shelterkit-profile-versions.php';
ShelterKit_Profile_Versions::register( '0.0.1', __DIR__ . '/includes/shelterkit/class-shelterkit-profile.php' );
PHP
cat > "${plugin}/helper.php" <<'PHP'
<?php
// Not the main file: no Plugin Name header.
PHP

export SHELTERKIT_PROFILE_SOURCE="$HERE"
run() { bash "${plugin}/bin/sync-shelter-profile.sh" "$@"; }

# --- making a copy -----------------------------------------------------------

out="$(run "v${VERSION}")" || fail "sync v${VERSION} exited non-zero"
ok "sync v${VERSION} runs"

for f in "${HERE}"/src/*; do
  [ -f "${plugin}/includes/shelterkit/$(basename "$f")" ] || fail "$(basename "$f") was not written"
done
ok "every file in src/ is written"

cmp -s "${plugin}/includes/shelterkit/shelterkit-profile-bindings.js" "${HERE}/src/shelterkit-profile-bindings.js" \
  || fail "the editor script differs from the source"
ok "the editor script is copied as it is"

want=0
got=0
for f in "${HERE}"/src/*.php; do
  copy="${plugin}/includes/shelterkit/$(basename "$f")"
  grep -q "'shelterkit'" "$copy" && fail "the placeholder domain survived in $(basename "$f")"
  w="$(grep -c "'shelterkit'" "$f" || true)"
  g="$(grep -c "'example-shelter'" "$copy" || true)"
  [ "$w" = "$g" ] || fail "expected ${w} rewritten lines in $(basename "$f"), found ${g}"
  want=$((want + w))
  got=$((got + g))
done
[ "$got" -gt 0 ] || fail "no line was rewritten"
ok "the domain is rewritten to the plugin's Text Domain header (${got} lines)"

grep -q "'shelterkit-profile'" "${plugin}/includes/shelterkit/class-shelterkit-profile.php" \
  || fail "the menu slug 'shelterkit-profile' was rewritten too"
grep -q "shelterkit_organization" "${plugin}/includes/shelterkit/class-shelterkit-profile.php" \
  || fail "the option name was rewritten"
ok "the menu slug and the option name are untouched"

# Apart from the domain, the copy is the source byte for byte.
for f in "${HERE}"/src/*.php; do
  if ! diff <(sed "s/'example-shelter'/'shelterkit'/g" "${plugin}/includes/shelterkit/$(basename "$f")") "$f" > /dev/null; then
    fail "the copy of $(basename "$f") differs from the source in more than the domain"
  fi
done
cmp -s "${plugin}/includes/shelterkit/class-shelterkit-profile-versions.php" "${HERE}/src/class-shelterkit-profile-versions.php" \
  || fail "the registry differs from the source"
ok "nothing else changes"

grep -q "ShelterKit_Profile_Versions::register( '${VERSION}', __DIR__" "${plugin}/some-repository-name.php" \
  || fail "the register() version was not set to ${VERSION}"
ok "register() now passes ${VERSION}"

for f in "${plugin}"/includes/shelterkit/*.php; do
  php -l "$f" > /dev/null || fail "the copy of $(basename "$f") does not parse"
done
ok "the copy parses"

# --- checking a copy ---------------------------------------------------------

run --check > /dev/null || fail "--check rejects a fresh copy"
ok "--check accepts a fresh copy"

cp "${plugin}/includes/shelterkit/class-shelterkit-profile.php" "${work}/saved.php"
echo "// a hand edit" >> "${plugin}/includes/shelterkit/class-shelterkit-profile.php"
run --check > /dev/null 2>&1 && fail "--check accepts a hand edit"
ok "--check rejects a hand edit"
cp "${work}/saved.php" "${plugin}/includes/shelterkit/class-shelterkit-profile.php"

perl -i -pe "s/register\\( '${VERSION}'/register( '9.9.9'/" "${plugin}/some-repository-name.php"
run --check > /dev/null 2>&1 && fail "--check accepts a register() version that differs from the copy"
ok "--check rejects a stale register() version"
run > /dev/null || fail "re-sync with no argument failed"
run --check > /dev/null || fail "re-sync with no argument did not repair register()"
ok "re-syncing the carried release repairs it"

touch "${plugin}/includes/shelterkit/notes.txt"
run --check > /dev/null 2>&1 && fail "--check accepts an extra file"
ok "--check rejects an extra file in includes/shelterkit"
rm "${plugin}/includes/shelterkit/notes.txt"

mv "${plugin}/includes/shelterkit/shelterkit-profile-bindings.js" "${work}/saved.js"
run --check > /dev/null 2>&1 && fail "--check accepts a copy without the editor script"
ok "--check rejects a missing file"
mv "${work}/saved.js" "${plugin}/includes/shelterkit/shelterkit-profile-bindings.js"

# --- the script itself -------------------------------------------------------

echo "# a hand edit" >> "${plugin}/bin/sync-shelter-profile.sh"
run --check > /dev/null 2>&1 && fail "--check accepts a sync script that is not the release's"
ok "--check rejects a sync script that is not the release's"
run > /dev/null || fail "re-sync with an edited script failed"
cmp -s "${plugin}/bin/sync-shelter-profile.sh" "$SCRIPT" || fail "the sync did not restore the release's script"
[ -x "${plugin}/bin/sync-shelter-profile.sh" ] || fail "the restored script is not executable"
run --check > /dev/null || fail "--check rejects the restored script"
ok "a sync replaces the script with the release's, and it stays executable"

# --- fetching a release ------------------------------------------------------

# Plugins fetch an annotated tag from GitHub. A local repository stands in
# for it, so this runs offline.
source_repo="${work}/source"
mkdir -p "${source_repo}/bin"
cp -R "${HERE}/src" "${source_repo}/"
cp "$SCRIPT" "${source_repo}/bin/"
git -C "$source_repo" init --quiet
git -C "$source_repo" add src bin
git -C "$source_repo" -c user.name=test -c user.email=test@example.invalid commit --quiet -m source
git -C "$source_repo" -c user.name=test -c user.email=test@example.invalid tag -a "v${VERSION}" -m release
fetch() { env -u SHELTERKIT_PROFILE_SOURCE SHELTERKIT_PROFILE_REPO="file://${source_repo}" bash "${plugin}/bin/sync-shelter-profile.sh" "$@"; }

rm -rf "${plugin}/includes/shelterkit"
err="$(fetch "v${VERSION}" 2>&1 > /dev/null)" || fail "fetching the tagged release failed: ${err}"
[ -z "$err" ] || fail "fetching an annotated tag printed to stderr: ${err}"
fetch --check > /dev/null || fail "--check rejects a copy fetched from the tag"
ok "a release is fetched from its annotated tag, quietly"

fetch v9.9.9 > /dev/null 2>&1 && fail "a tag that does not exist was accepted"
ok "a release that was never tagged is refused"

git -C "$source_repo" tag v99.0.0
fetch --check 2>&1 | grep -q "v99.0.0 is available" || fail "--check did not mention a newer release"
ok "--check mentions a newer release without failing"

# --- refusing what it cannot do ----------------------------------------------

run v0.0.0 > /dev/null 2>&1 && fail "a release whose VERSION differs was accepted"
ok "a release must declare the version it is tagged with"

perl -i -pe 's/Text Domain: example-shelter/Text Domain: shelterkit/' "${plugin}/some-repository-name.php"
run --check > /dev/null 2>&1 && fail "the placeholder accepted as a plugin's domain"
ok "the placeholder cannot be a plugin's text domain"

echo "All ${pass} sync checks passed."
