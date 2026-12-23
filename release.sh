#!/bin/bash
set -euo pipefail

# ============================================================================
# release.sh — Automate version bump, build, package, and GitHub release
# ============================================================================

PLUGIN_FILE="./wp-museum.php"
README_FILE="./readme.txt"
BASE_RELEASE_DIR="./release"
SUB_RELEASE_DIR="wp-museum"
RELEASE_DIR="${BASE_RELEASE_DIR}/${SUB_RELEASE_DIR}"
RELEASE_FILE="${SUB_RELEASE_DIR}.zip"
BLOCKS_BUILD_DIR="./build"
REACT_DIR="${RELEASE_DIR}/react"

# --- Defaults ---------------------------------------------------------------
BUMP_TYPE=""
DRY_RUN=false
SKIP_BUILD=false
ALLOW_BRANCH=false
PACKAGE_ONLY=false

# ============================================================================
# Helpers
# ============================================================================

usage() {
	cat <<-'USAGE'
	Usage: ./release.sh --major | --minor | --patch | --current [OPTIONS]

	Version bump (exactly one required):
	  --major         Bump major version (0.7.5 -> 1.0.0)
	  --minor         Bump minor version (0.7.5 -> 0.8.0)
	  --patch         Bump patch version (0.7.5 -> 0.7.6)
	  --current       Release the version already in wp-museum.php

	Options:
	  --dry-run       Preview version, release notes, and commands without executing
	  --skip-build    Skip npm build step (reuse existing build/ directory)
	  --allow-branch  Allow release from a non-main branch
	  --package-only  Build the zip from the working tree at the current version
	                  and stop: no version bump, commit, tag, push or release
	  --help          Show usage
	USAGE
}

die() {
	echo "Error: $*" >&2
	exit 1
}

info() {
	echo "==> $*"
}

# Read the current version from wp-museum.php header
read_version() {
	sed -n 's/^[[:space:]]*\* Version:[[:space:]]*\(.*\)$/\1/p' "$PLUGIN_FILE" | tr -d '[:space:]'
}

# Compute the next version given current version and bump type
compute_new_version() {
	local current="$1" bump="$2"
	local major minor patch
	IFS='.' read -r major minor patch <<< "$current"

	case "$bump" in
		major) echo "$((major + 1)).0.0" ;;
		minor) echo "${major}.$((minor + 1)).0" ;;
		patch) echo "${major}.${minor}.$((patch + 1))" ;;
		current) echo "$current" ;;
	esac
}

# Get the previous tag (most recent tag reachable from HEAD)
get_previous_tag() {
	git describe --tags --abbrev=0 2>/dev/null || echo ""
}

# Generate release notes from git log between two refs
generate_release_notes() {
	local prev_tag="$1" new_tag="$2"
	local log_range notes

	if [ -n "$prev_tag" ]; then
		log_range="${prev_tag}..HEAD"
	else
		log_range="HEAD"
	fi

	# Get commits, filtering out version bump and merge commits
	notes=$(git log --format="- %s" "$log_range" \
		| grep -v -E "^- (Version bump to|Merge (branch|pull request))" \
		|| true)

	if [ -z "$notes" ]; then
		notes="- Maintenance release"
	fi

	echo "$notes"

	if [ -n "$prev_tag" ]; then
		echo ""
		echo "**Full Changelog**: https://github.com/Epistemic-Technology/wp-museum/compare/${prev_tag}...${new_tag}"
	fi
}

# Build the JS/CSS bundles into build/
build_assets() {
	if [ "$SKIP_BUILD" = false ]; then
		info "Building assets..."
		rm -rf "$BLOCKS_BUILD_DIR"
		npm run build
	else
		info "Skipping build (--skip-build)."
	fi
	if [ ! -d "$BLOCKS_BUILD_DIR" ] || [ -z "$(ls -A "$BLOCKS_BUILD_DIR")" ]; then
		die "Build directory ${BLOCKS_BUILD_DIR} is empty or missing."
	fi
}

# Assemble release/wp-museum/ and zip it
package_plugin() {
	info "Packaging release..."

	rm -rf "$RELEASE_DIR" "${BASE_RELEASE_DIR:?}/${RELEASE_FILE}"
	mkdir -p "$RELEASE_DIR" "$REACT_DIR"

	cp "$PLUGIN_FILE" "$RELEASE_DIR/"
	cp -r ./src/* "$RELEASE_DIR/"
	cp -r "$BLOCKS_BUILD_DIR"/* "$REACT_DIR/"
	cp ./readme.txt ./LICENSE.md "$RELEASE_DIR/"
	cp -r ./languages "$RELEASE_DIR/"

	# The TypeScript and Sass sources are compiled into react/ and are public
	# in the repository linked from readme.txt. The Museum Remote bundles
	# belong to the companion plugin.
	find "$RELEASE_DIR" -type f \( -name '*.ts' -o -name '*.tsx' -o -name '*.scss' \) -delete
	find "$RELEASE_DIR" -mindepth 2 -type f -name '*.md' -delete
	find "$REACT_DIR" -maxdepth 1 -type f \( -name 'museum-remote-*' -o -name 'remote*.css' -o -name 'style-remote*.css' \) -delete
	# Blocks run from react/blocks; only the shared PHP is used from blocks/.
	find "$RELEASE_DIR/blocks" -mindepth 1 -maxdepth 1 -type d -exec rm -rf {} +
	find "$RELEASE_DIR" -type d -empty -delete

	# Release builds use the flattened directory layout.
	sed -i.bak 's/const DEV_BUILD = true/const DEV_BUILD = false/' "$RELEASE_DIR/wp-museum.php" && rm "$RELEASE_DIR/wp-museum.php.bak"
	grep -q 'const DEV_BUILD = false' "$RELEASE_DIR/wp-museum.php" || die "Could not turn off DEV_BUILD in the release copy."

	(cd "$BASE_RELEASE_DIR" && zip -qr "$RELEASE_FILE" "$SUB_RELEASE_DIR")
	info "Created ${BASE_RELEASE_DIR}/${RELEASE_FILE}"
}

# ============================================================================
# Argument parsing
# ============================================================================

while [ $# -gt 0 ]; do
	case "$1" in
		--major)      BUMP_TYPE="major" ;;
		--minor)      BUMP_TYPE="minor" ;;
		--patch)      BUMP_TYPE="patch" ;;
		--current)    BUMP_TYPE="current" ;;
		--dry-run)    DRY_RUN=true ;;
		--skip-build) SKIP_BUILD=true ;;
		--allow-branch) ALLOW_BRANCH=true ;;
		--package-only) PACKAGE_ONLY=true ;;
		--help)       usage; exit 0 ;;
		*)            die "Unknown option: $1. Use --help for usage." ;;
	esac
	shift
done

if [ "$PACKAGE_ONLY" = true ]; then
	build_assets
	package_plugin
	exit 0
fi

if [ -z "$BUMP_TYPE" ]; then
	usage
	die "Exactly one of --major, --minor, --patch or --current is required."
fi

# ============================================================================
# Pre-flight checks
# ============================================================================

info "Running pre-flight checks..."

# Branch check
CURRENT_BRANCH=$(git rev-parse --abbrev-ref HEAD)
if [ "$CURRENT_BRANCH" != "main" ] && [ "$ALLOW_BRANCH" = false ]; then
	die "Must be on 'main' branch (currently on '${CURRENT_BRANCH}'). Use --allow-branch to override."
fi

# Clean working tree
if [ -n "$(git status --porcelain)" ]; then
	die "Working tree is not clean. Commit or stash changes before releasing."
fi

# Required tools
for tool in npm gh git zip; do
	if ! command -v "$tool" &>/dev/null; then
		die "Required tool '$tool' not found in PATH."
	fi
done

# GitHub CLI auth
if ! gh auth status &>/dev/null; then
	die "'gh auth status' failed. Please authenticate with: gh auth login"
fi

# Read current version and compute new version
CURRENT_VERSION=$(read_version)
if [ -z "$CURRENT_VERSION" ]; then
	die "Could not read current version from ${PLUGIN_FILE}."
fi

NEW_VERSION=$(compute_new_version "$CURRENT_VERSION" "$BUMP_TYPE")
NEW_TAG="v${NEW_VERSION}"

# Check tag doesn't already exist
if git rev-parse "$NEW_TAG" &>/dev/null; then
	die "Tag '${NEW_TAG}' already exists."
fi

grep -q "^= ${NEW_VERSION} =\$" "$README_FILE" || die "Add a changelog entry for ${NEW_VERSION} to ${README_FILE} first."

PREV_TAG=$(get_previous_tag)

info "Current version: ${CURRENT_VERSION}"
info "New version:     ${NEW_VERSION} (${BUMP_TYPE} bump)"
info "New tag:         ${NEW_TAG}"
info "Previous tag:    ${PREV_TAG:-<none>}"

# ============================================================================
# Dry-run mode
# ============================================================================

if [ "$DRY_RUN" = true ]; then
	echo ""
	echo "========== DRY RUN =========="
	echo ""
	echo "Release notes preview:"
	echo "---"
	generate_release_notes "$PREV_TAG" "$NEW_TAG"
	echo "---"
	echo ""
	echo "Commands that would execute:"
	echo "  1. Set the version to ${NEW_VERSION} in ${PLUGIN_FILE} and ${README_FILE}"
	echo "  2. git add ${PLUGIN_FILE} ${README_FILE} && git commit -m \"Version bump to ${NEW_VERSION}\""
	if [ "$SKIP_BUILD" = false ]; then
		echo "  3. rm -rf ${BLOCKS_BUILD_DIR} && npm run build"
	else
		echo "  3. (skipped) npm run build"
	fi
	echo "  4. Create ${BASE_RELEASE_DIR}/${RELEASE_FILE} with packaged plugin"
	echo "  5. git tag -a ${NEW_TAG} -m \"Release ${NEW_TAG}\""
	echo "  6. git push origin ${CURRENT_BRANCH} && git push origin --tags"
	echo "  7. gh release create ${NEW_TAG} ${BASE_RELEASE_DIR}/${RELEASE_FILE} --title \"${NEW_TAG}\" --draft"
	echo ""
	echo "No changes were made."
	exit 0
fi

# ============================================================================
# Step 1: Version bump
# ============================================================================

info "Bumping version in ${PLUGIN_FILE}..."
sed -i.bak -e "s/\\* Version: ${CURRENT_VERSION}/* Version: ${NEW_VERSION}/" \
	-e "s/const PLUGIN_VERSION = '${CURRENT_VERSION}'/const PLUGIN_VERSION = '${NEW_VERSION}'/" "$PLUGIN_FILE" && rm "${PLUGIN_FILE}.bak"
sed -i.bak "s/^Stable tag: .*/Stable tag: ${NEW_VERSION}/" "$README_FILE" && rm "${README_FILE}.bak"

# Verify the change
grep -q "const PLUGIN_VERSION = '${NEW_VERSION}'" "$PLUGIN_FILE" || die "PLUGIN_VERSION is not ${NEW_VERSION}."
grep -q "^Stable tag: ${NEW_VERSION}\$" "$README_FILE" || die "The stable tag in ${README_FILE} is not ${NEW_VERSION}."
UPDATED_VERSION=$(read_version)
if [ "$UPDATED_VERSION" != "$NEW_VERSION" ]; then
	die "Version update failed. Expected '${NEW_VERSION}', got '${UPDATED_VERSION}'."
fi

if [ "$BUMP_TYPE" != "current" ]; then
	git add "$PLUGIN_FILE" "$README_FILE"
	git commit -m "Version bump to ${NEW_VERSION}"
	info "Committed version bump."
fi

# ============================================================================
# Steps 2-3: Build and package
# ============================================================================

build_assets
package_plugin

# ============================================================================
# Step 4: Tag and push
# ============================================================================

info "Tagging ${NEW_TAG}..."
git tag -a "$NEW_TAG" -m "Release ${NEW_TAG}"

info "Pushing to origin..."
git push origin "$CURRENT_BRANCH"
git push origin --tags

# ============================================================================
# Step 5: GitHub release
# ============================================================================

info "Creating GitHub draft release..."

RELEASE_NOTES=$(generate_release_notes "$PREV_TAG" "$NEW_TAG")

gh release create "$NEW_TAG" \
	"${BASE_RELEASE_DIR}/${RELEASE_FILE}" \
	--title "$NEW_TAG" \
	--notes "$RELEASE_NOTES" \
	--draft

RELEASE_URL=$(gh release view "$NEW_TAG" --json url --jq '.url')

# ============================================================================
# Step 6: Cleanup
# ============================================================================

info "Cleaning up release directory..."
rm -rf "$RELEASE_DIR"

# ============================================================================
# Summary
# ============================================================================

echo ""
echo "============================================"
echo "  Release ${NEW_TAG} created successfully!"
echo "============================================"
echo ""
echo "  Version:       ${NEW_VERSION}"
echo "  Tag:           ${NEW_TAG}"
echo "  Zip:           ${BASE_RELEASE_DIR}/${RELEASE_FILE}"
echo "  Draft release: ${RELEASE_URL}"
echo ""
echo "  Review the draft release on GitHub and publish when ready."
echo ""
