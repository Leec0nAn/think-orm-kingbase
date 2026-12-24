#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 2 || ! ${1:-} =~ ^[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    printf '%s\n' '用法：bash build.sh <适配包版本> <输出目录>' >&2
    exit 2
fi

version=$1
package_dir=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
repo_root=$(cd -- "$package_dir/../.." && pwd -P)
mkdir -p -- "$2"
output_dir=$(cd -- "$2" && pwd -P)
archive="$output_dir/thinkorm4-kingbase-$version.zip"
if [[ -e "$archive" || -L "$archive" ]]; then
    printf '输出文件已存在：%s\n' "$archive" >&2
    exit 1
fi

stage=$(mktemp -d "$output_dir/.thinkorm4-kingbase.XXXXXXXX")
trap 'rm -rf -- "${stage:?}"' EXIT

# Composer 索引和 ZIP 共用包清单。
php -r '
    $index = json_decode(file_get_contents($argv[1]), true);
    if (!isset($index["packages"]["kingbase/thinkorm4-kingbase"][$argv[2]])) {
        fwrite(STDERR, "Composer 索引未登记该适配包版本。" . PHP_EOL);
        exit(1);
    }
    $package = $index["packages"]["kingbase/thinkorm4-kingbase"][$argv[2]];
    unset($package["version"], $package["dist"]);
    $manifest = json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($manifest === false || file_put_contents($argv[3], $manifest . PHP_EOL) === false) {
        exit(1);
    }
' "$package_dir/packages.json" "$version" "$stage/composer.json"

for module in builder concern connector; do
    install -d -- "$stage/src/db/$module"
    install -m 0644 -- "$repo_root/src/db/$module"/Kingbase*.php "$stage/src/db/$module/"
done
install -m 0644 -- "$repo_root/LICENSE" "$stage/LICENSE"

(cd -- "$stage" && zip -q -r package.zip composer.json LICENSE src)
ln -- "$stage/package.zip" "$archive"
printf '已构建 %s\n' "$archive"
