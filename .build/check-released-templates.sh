#!/usr/bin/env bash
#
# Compare the en_US email templates with the ones of a Maho release.
# The exit code is 0 when they are the same, 1 when they are different, and more than 1 on an error.
#
# Usage: .build/check-released-templates.sh <maho tag>
#
# SPDX-FileCopyrightText: 2026 Maho <https://mahocommerce.com>
# SPDX-License-Identifier: OSL-3.0

set -euo pipefail

tag=$1
cd "$(dirname "$0")/.."

released=$(mktemp -d)
trap 'rm -rf "$released"' EXIT
git clone --quiet --depth 1 --branch "$tag" --filter=blob:none --sparse \
  https://github.com/MahoCommerce/maho.git "$released" 2>/dev/null
git -C "$released" sparse-checkout set app/locale/en_US/template

status=0
changes=$(diff -rq "$released/app/locale/en_US/template" en_US/template) || status=$?
if [ "$status" -gt 1 ]; then
  exit "$status"
fi
if [ "$status" -eq 1 ]; then
  echo "$changes" | sed "s#$released/#Maho $tag: #g"
  echo "::error::The email templates are not the ones of Maho $tag. Publish to dev-main only, or wait for the next Maho release."
  exit 1
fi
echo "The email templates are the ones of Maho $tag."
