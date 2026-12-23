#!/usr/bin/env bash
#
# Check the tag of a publish, and print the Maho version that the packs require.
#
# en_US comes from the main branch of Maho. An email template of the next version can break the
# emails of a released one, so a tag for a released version needs the templates of that release.
#
# Usage: .build/check-tag.sh <tag, or an empty string for dev-main only>
#
# SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
# SPDX-License-Identifier: OSL-3.0

set -euo pipefail

tag=${1:-}
if [ -z "$tag" ]; then
  echo "CONSTRAINT=dev-main"
  exit 0
fi
if ! [[ "$tag" =~ ^([0-9]{2}\.[0-9]{1,2})\.[0-9]+$ ]]; then
  echo "::error::The tag \"$tag\" is not valid. Use the Maho version and a number, such as 27.1.0." >&2
  exit 1
fi
series=${BASH_REMATCH[1]}

release=$(gh release list -R MahoCommerce/maho --exclude-drafts --exclude-pre-releases --limit 100 \
  --json tagName --jq '.[].tagName' | grep -E '^[0-9]+\.[0-9]+\.[0-9]+$' | sort -V | tail -n 1)
newest=$(printf '%s\n%s\n' "${release%.*}" "$series" | sort -V | tail -n 1)

if [ "$series" = "${release%.*}" ] || [ "$newest" != "$series" ]; then
  "$(dirname "$0")/check-released-templates.sh" "$release" >&2
fi
echo "CONSTRAINT=>=${series} || dev-main"
