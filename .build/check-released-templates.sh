#!/usr/bin/env bash
#
# Stop when the en_US email templates are not the ones of a Maho release.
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

if ! changes=$(diff -rq "$released/app/locale/en_US/template" en_US/template); then
  echo "$changes" | sed "s#$released/#Maho $tag: #g"
  echo "::error::The email templates are not the ones of Maho $tag. Publish after the next Maho release."
  exit 1
fi
echo "The email templates are the ones of Maho $tag."
