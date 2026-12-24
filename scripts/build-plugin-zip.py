#!/usr/bin/env python3
"""Build a deterministic, inspected WordPress plugin ZIP."""

from __future__ import annotations

import argparse
import hashlib
import json
import re
import sys
from pathlib import Path, PurePosixPath
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo


ALLOWED_APPLICATION_FILES = {
    "assets/ASSET-LICENSES.json",
    "assets/catalog/catalog.css",
    "assets/catalog/catalog.js",
    "assets/catalog/films/clip-balance.webp",
    "assets/catalog/films/clip-bed.webp",
    "assets/catalog/films/clip-bubble.webp",
    "assets/catalog/films/clip-catch.webp",
    "assets/catalog/films/clip-lamp.webp",
    "assets/catalog/films/clip-listen.webp",
    "assets/catalog/films/clip-screw.webp",
    "assets/catalog/films/clip-smile.webp",
    "assets/catalog/films/clip-story.webp",
    "assets/catalog/films/clip-turn.webp",
    "assets/catalog/films/clip-wake.webp",
    "assets/catalog/films/elin-tile.webp",
    "assets/catalog/films/elin.webp",
    "assets/catalog/films/kaia-tile.webp",
    "assets/catalog/films/kaia.webp",
    "assets/catalog/films/scene-elin-1.webp",
    "assets/catalog/films/scene-elin-2.webp",
    "assets/catalog/films/scene-elin-3.webp",
    "assets/catalog/films/scene-elin-4.webp",
    "assets/catalog/films/scene-elin-5.webp",
    "assets/catalog/films/scene-elin-6.webp",
    "assets/catalog/films/scene-elin-7.webp",
    "assets/catalog/films/scene-elin-8.webp",
    "assets/catalog/films/scene-kaia-1.webp",
    "assets/catalog/films/scene-kaia-2.webp",
    "assets/catalog/films/scene-kaia-3.webp",
    "assets/catalog/films/scene-tavor-1.webp",
    "assets/catalog/films/scene-tavor-2.webp",
    "assets/catalog/films/scene-tavor-3.webp",
    "assets/catalog/films/scene-tavor-4.webp",
    "assets/catalog/films/tavor-tile.webp",
    "assets/catalog/films/tavor.webp",
    "assets/catalog/img/elin-exploded-1100.webp",
    "assets/catalog/img/elin-exploded-640.webp",
    "assets/catalog/img/elin-head-1100.webp",
    "assets/catalog/img/elin-head-640.webp",
    "assets/catalog/img/elin-xray-1100.webp",
    "assets/catalog/img/elin-xray-640.webp",
    "assets/catalog/img/figure-elin-400.webp",
    "assets/catalog/img/figure-elin-800.webp",
    "assets/catalog/img/figure-kaia-400.webp",
    "assets/catalog/img/figure-kaia-800.webp",
    "assets/catalog/img/figure-tavor-400.webp",
    "assets/catalog/img/figure-tavor-800.webp",
    "assets/catalog/img/knit-800.webp",
    "assets/catalog/img/og-elin-1200.jpg",
    "assets/catalog/img/og-elin-head-1200.jpg",
    "assets/catalog/img/og-head-1200.jpg",
    "assets/catalog/img/og-kaia-1200.jpg",
    "assets/catalog/img/og-parts-1200.jpg",
    "assets/catalog/img/og-prices-1200.jpg",
    "assets/catalog/img/og-tavor-1200.jpg",
    "assets/catalog/img/og-unitree-1200.jpg",
    "assets/catalog/img/og-unitree-g1-1200.jpg",
    "assets/catalog/img/og-unitree-r1-1200.jpg",
    "assets/catalog/img/og-watch-elin-1200.jpg",
    "assets/catalog/img/og-watch-kaia-1200.jpg",
    "assets/catalog/img/og-watch-tavor-1200.jpg",
    "assets/catalog/img/portrait-elin-480.webp",
    "assets/catalog/img/portrait-elin-720.webp",
    "assets/catalog/img/portrait-kaia-480.webp",
    "assets/catalog/img/portrait-kaia-720.webp",
    "assets/catalog/img/portrait-tavor-480.webp",
    "assets/catalog/img/portrait-tavor-720.webp",
    "assets/catalog/img/unitree-g1-figure.svg",
    "assets/catalog/img/unitree-r1-figure.svg",
    "assets/catalog/img/unitree-robots-height.svg",
    "assets/catalog/part.css",
    "assets/catalog/part.js",
    "assets/catalog/parts/61800-2rs1.webp",
    "assets/catalog/parts/61804-2rs1.webp",
    "assets/catalog/parts/683zz.webp",
    "assets/catalog/parts/684-2z.webp",
    "assets/catalog/parts/bmi270.webp",
    "assets/catalog/parts/button-screw-7380.webp",
    "assets/catalog/parts/countersunk-10642.webp",
    "assets/catalog/parts/csd18540q5b.webp",
    "assets/catalog/parts/dowel-pin-8734.webp",
    "assets/catalog/parts/ecoflex-00-30.webp",
    "assets/catalog/parts/hex-nut-4032.webp",
    "assets/catalog/parts/iso-4762.webp",
    "assets/catalog/parts/jst-gh.webp",
    "assets/catalog/parts/max98357a.webp",
    "assets/catalog/parts/molex-micro-fit.webp",
    "assets/catalog/parts/mr52zz.webp",
    "assets/catalog/parts/shoulder-bolt-7379.webp",
    "assets/catalog/parts/sn74lvc2g241.webp",
    "assets/catalog/parts/stm32g474ret6.webp",
    "assets/catalog/parts/t5848.webp",
    "assets/catalog/parts/tps56c215.webp",
    "assets/catalog/parts/washer-7089.webp",
    "assets/catalog/parts/x3p-cable.webp",
    "assets/catalog/parts/xc330-m288-t.webp",
    "assets/catalog/parts/xl330-m288-t.webp",
    "assets/catalog/parts/xm430-w350-t.webp",
    "assets/catalog/real.css",
    "assets/catalog/real.js",
    "assets/catalog/robot/face.webp",
    "assets/catalog/robot/lines.json",
    "assets/catalog/robot/mech.webp",
    "assets/catalog/robot/s01-a1.webp",
    "assets/catalog/robot/s01-a2.webp",
    "assets/catalog/robot/s01-a3.webp",
    "assets/catalog/robot/s01-a4.webp",
    "assets/catalog/robot/s01-a5.webp",
    "assets/catalog/robot/s01-a6.webp",
    "assets/catalog/robot/s01-b1.webp",
    "assets/catalog/robot/s01-b10.webp",
    "assets/catalog/robot/s01-b4.webp",
    "assets/catalog/robot/s01-b5.webp",
    "assets/catalog/robot/s01-b6.webp",
    "assets/catalog/robot/s01-b7.webp",
    "assets/catalog/robot/s01-b9.webp",
    "assets/catalog/robot/s01-c1.webp",
    "assets/catalog/robot/s01-c11.webp",
    "assets/catalog/robot/s01-c2.webp",
    "assets/catalog/robot/s01-c3.webp",
    "assets/catalog/robot/s01-c4.webp",
    "assets/catalog/robot/s01-c5.webp",
    "assets/catalog/robot/s01-c6.webp",
    "assets/catalog/robot/s01-c7.webp",
    "assets/catalog/robot/s01-c8.webp",
    "assets/catalog/robot/s01-c9.webp",
    "assets/catalog/robot/s01-d1.webp",
    "assets/catalog/robot/s01-d2.webp",
    "assets/catalog/robot/s01-d4.webp",
    "assets/catalog/robot/s01-d5.webp",
    "assets/catalog/robot/s01-d6.webp",
    "assets/catalog/robot/s01-d7.webp",
    "assets/catalog/robot/s01-d8.webp",
    "assets/catalog/robot/s01-d9.webp",
    "assets/catalog/robot/s01-e1.webp",
    "assets/catalog/robot/s01-e2.webp",
    "assets/catalog/robot/s01-e3.webp",
    "assets/catalog/robot/s01-e4.webp",
    "assets/catalog/robot/s01-e5.webp",
    "assets/catalog/robot/s01-f1.webp",
    "assets/catalog/robot/s01-f2.webp",
    "assets/catalog/robot/s01-f3.webp",
    "assets/catalog/robot/s01-f4.webp",
    "assets/catalog/robot/s01-f5.webp",
    "assets/catalog/robot/s01-g1.webp",
    "assets/catalog/robot/s01-g2.webp",
    "assets/catalog/robot/s01-g3.webp",
    "assets/catalog/robot/s01-g4.webp",
    "assets/catalog/robot/s01-g5.webp",
    "assets/catalog/robot/s01-g6.webp",
    "assets/catalog/robot/s01-g7.webp",
    "assets/catalog/robot/s01-g8.webp",
    "assets/catalog/robot/s01-h1.webp",
    "assets/catalog/robot/s01-h2.webp",
    "assets/catalog/robot/s01-h3.webp",
    "assets/catalog/robot/s01-h4.webp",
    "assets/catalog/robot/s01-h5.webp",
    "assets/catalog/robot/s01-h6.webp",
    "assets/catalog/robot/s01-j1.webp",
    "assets/catalog/robot/s01-j4.webp",
    "assets/catalog/robot/s01-k1.webp",
    "assets/catalog/robot/s01-k2.webp",
    "assets/catalog/robot/s01-k3.webp",
    "assets/catalog/robot/s01-k4.webp",
    "assets/catalog/robot/s01-k5.webp",
    "assets/catalog/robot/s01-k6.webp",
    "assets/catalog/robot/s01-k7.webp",
    "assets/catalog/robot/s01-k8.webp",
    "assets/catalog/robot/s01-l1.webp",
    "assets/catalog/robot/s01-l2.webp",
    "assets/catalog/robot/s01-l3.webp",
    "assets/catalog/robot/s01-l4.webp",
    "assets/catalog/robot/s01-l6.webp",
    "assets/catalog/robot/s01-l7.webp",
    "assets/catalog/robot/s01-l8.webp",
    "assets/catalog/robot/s01-m1.webp",
    "assets/catalog/robot/s01-m10.webp",
    "assets/catalog/robot/s01-m2.webp",
    "assets/catalog/robot/s01-m3.webp",
    "assets/catalog/robot/s01-m4.webp",
    "assets/catalog/robot/s01-m5.webp",
    "assets/catalog/robot/s01-m6.webp",
    "assets/catalog/robot/s01-m7.webp",
    "assets/catalog/robot/s01-m8.webp",
    "assets/catalog/robot/s01-m9.webp",
    "assets/catalog/viewer.js",
    "assets/flagship-concept-v1-648.jpg",
    "assets/flagship-concept-v1.png",
    "assets/flagship-system.css",
    "assets/flagship-system.js",
    "blocks/flagship-system/block.json",
    "blocks/flagship-system/render.php",
    "blocks/golden-slice/block.json",
    "blocks/golden-slice/render.php",
    "readme.txt",
    "resources/catalog/catalog.json",
    "resources/catalog/films.json",
    "resources/catalog/watch.json",
    "resources/market/humanoid-prices.json",
    "resources/publication/golden-slice.v0.php",
    "resources/robots/kaia.json",
    "resources/robots/real/LICENSE-unitree_ros.txt",
    "resources/robots/real/unitree-g1.json",
    "resources/robots/real/unitree-r1.json",
    "resources/robots/real/unitree.json",
    "resources/robots/tavor.json",
    "robbottx-core.php",
    "src/Catalog/Catalog.php",
    "src/Catalog/Schema.php",
    "src/Catalog/SitemapProvider.php",
    "src/Catalog/View.php",
    "src/Discovery/PublicDiscovery.php",
    "src/Lifecycle.php",
    "src/Plugin.php",
    "src/Presentation/Assets.php",
    "src/Presentation/Blocks.php",
    "src/Presentation/FlagshipSystemRenderer.php",
    "src/Presentation/GoldenSliceRenderer.php",
    "src/Presentation/Seo.php",
    "src/Projection/MetaFields.php",
    "src/Projection/PostTypes.php",
    "src/Projection/PublicationGate.php",
    "src/Publication/SnapshotRepository.php",
    "src/Rest/HealthController.php",
    "src/Updates/UpdateChecker.php",
    "uninstall.php",
    "views/catalog/concept.php",
    "views/catalog/gate.php",
    "views/catalog/layout.php",
    "views/catalog/maker.php",
    "views/catalog/part-drawing.php",
    "views/catalog/part.php",
    "views/catalog/parts.php",
    "views/catalog/prices.php",
    "views/catalog/real-kit.php",
    "views/catalog/real.php",
    "views/catalog/robot.php",
    "views/catalog/robots.php",
    "views/catalog/system.php",
    "views/catalog/watch.php",
    "views/flagship-system.php",
    "views/golden-slice.php",
}
VENDORED_PREFIX = "lib/plugin-update-checker/"
VENDORED_FILE_COUNT = 117
VENDORED_TREE_SHA256 = (
    "5eee344091bc55556d5872d82dcd0531f597d0c5cbe029c1b5cdcef45c5ded18"
)


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser()
    parser.add_argument("--plugin-dir", required=True, type=Path)
    parser.add_argument("--slug", required=True)
    parser.add_argument("--version", required=True)
    parser.add_argument("--main-file", required=True)
    parser.add_argument("--version-constant", required=True)
    parser.add_argument("--output-dir", required=True, type=Path)
    parser.add_argument("--require-marker")
    return parser.parse_args()


def fail(message: str) -> None:
    raise SystemExit(message)


def tree_digest(root: Path, files: list[Path]) -> str:
    digest = hashlib.sha256()
    for file_path in sorted(
        files,
        key=lambda path: path.relative_to(root).as_posix(),
    ):
        relative = file_path.relative_to(root).as_posix()
        file_digest = hashlib.sha256(file_path.read_bytes()).hexdigest()
        digest.update(relative.encode("utf-8"))
        digest.update(b"\0")
        digest.update(file_digest.encode("ascii"))
        digest.update(b"\n")
    return digest.hexdigest()


def collect_allowed_files(plugin_dir: Path) -> list[Path]:
    files = sorted(
        (path for path in plugin_dir.rglob("*") if path.is_file()),
        key=lambda path: path.relative_to(plugin_dir).as_posix(),
    )
    application_files: set[str] = set()
    vendored_files: list[Path] = []
    unexpected: list[str] = []

    for file_path in files:
        relative = file_path.relative_to(plugin_dir).as_posix()
        if relative.startswith(VENDORED_PREFIX):
            vendored_files.append(file_path)
        elif relative in ALLOWED_APPLICATION_FILES:
            application_files.add(relative)
        else:
            unexpected.append(relative)

    missing = sorted(ALLOWED_APPLICATION_FILES - application_files)
    if unexpected:
        fail(
            "Unexpected plugin package files:\n- "
            + "\n- ".join(unexpected)
        )
    if missing:
        fail(
            "Required plugin package files are missing:\n- "
            + "\n- ".join(missing)
        )
    if len(vendored_files) != VENDORED_FILE_COUNT:
        fail("Vendored dependency file count does not match its pinned inventory.")

    vendor_root = plugin_dir / VENDORED_PREFIX.rstrip("/")
    if tree_digest(vendor_root, vendored_files) != VENDORED_TREE_SHA256:
        fail("Vendored dependency inventory or checksums changed.")

    return files


def assert_version(main_text: str, version: str, constant: str) -> None:
    header = re.search(r"^\s*\*\s*Version:\s*([^\s]+)", main_text, re.MULTILINE)
    if not header or header.group(1) != version:
        fail("Plugin header version does not match requested version.")

    constant_pattern = re.compile(
        rf"(?:define\s*\(\s*['\"]{re.escape(constant)}['\"]\s*,\s*['\"]{re.escape(version)}['\"]|"
        rf"const\s+{re.escape(constant)}\s*=\s*['\"]{re.escape(version)}['\"])"
    )
    if not constant_pattern.search(main_text):
        fail("Plugin version constant does not match requested version.")


def zip_info(name: str, executable: bool) -> ZipInfo:
    info = ZipInfo(name, date_time=(1980, 1, 1, 0, 0, 0))
    info.compress_type = ZIP_DEFLATED
    info.create_system = 3
    info.external_attr = ((0o755 if executable else 0o644) & 0xFFFF) << 16
    return info


def main() -> int:
    args = parse_args()
    plugin_dir = args.plugin_dir.resolve()
    main_file = plugin_dir / args.main_file

    if not plugin_dir.is_dir() or not main_file.is_file():
        fail("Plugin directory or main file is missing.")
    if not re.fullmatch(r"[a-z0-9-]+", args.slug):
        fail("Slug must contain lowercase letters, digits, and hyphens only.")
    if plugin_dir.name != args.slug:
        fail("Plugin directory name must equal the stable plugin slug.")

    main_text = main_file.read_text(encoding="utf-8")
    assert_version(main_text, args.version, args.version_constant)

    files = collect_allowed_files(plugin_dir)
    if not files:
        fail("No package files found.")

    combined_text = ""
    for file_path in files:
        relative = file_path.relative_to(plugin_dir)
        lower = relative.as_posix().lower()
        if "\\" in lower or "legacy-catalog" in lower or "catalog-images" in lower:
            fail(f"Forbidden path in package: {relative}")
        if file_path.suffix.lower() in {".php", ".json", ".js", ".css", ".txt", ".md"}:
            combined_text += file_path.read_text(encoding="utf-8", errors="strict")

    if args.require_marker and args.require_marker not in combined_text:
        fail("Required release marker is absent from package source.")

    args.output_dir.mkdir(parents=True, exist_ok=True)
    output = args.output_dir / f"{args.slug}-{args.version}.zip"

    with ZipFile(output, "w", compression=ZIP_DEFLATED, compresslevel=9) as archive:
        for file_path in files:
            relative = PurePosixPath(args.slug) / PurePosixPath(
                file_path.relative_to(plugin_dir).as_posix()
            )
            data = file_path.read_bytes()
            executable = file_path.suffix.lower() in {".sh", ".py"}
            archive.writestr(zip_info(str(relative), executable), data)

    digest = hashlib.sha256(output.read_bytes()).hexdigest()

    with ZipFile(output, "r") as archive:
        names = archive.namelist()
        if any("\\" in name for name in names):
            fail("ZIP contains Windows path separators.")
        if any(not name.startswith(f"{args.slug}/") for name in names):
            fail("ZIP contains an unexpected root.")
        if archive.testzip() is not None:
            fail("ZIP integrity test failed.")
        packaged_main = archive.read(f"{args.slug}/{args.main_file}").decode("utf-8")
        assert_version(packaged_main, args.version, args.version_constant)

    inventory = {
        "artifact": output.name,
        "version": args.version,
        "zip_bytes": output.stat().st_size,
        "zip_sha256": digest,
        "files": [
            {
                "path": (
                    PurePosixPath(args.slug)
                    / PurePosixPath(file_path.relative_to(plugin_dir).as_posix())
                ).as_posix(),
                "bytes": file_path.stat().st_size,
                "sha256": hashlib.sha256(file_path.read_bytes()).hexdigest(),
            }
            for file_path in files
        ],
    }
    inventory_path = args.output_dir / f"{args.slug}-{args.version}.inventory.json"
    inventory_path.write_bytes(
        (
            json.dumps(inventory, indent=2, sort_keys=True) + "\n"
        ).encode("utf-8")
    )

    print(f"{output}\t{output.stat().st_size}\t{digest}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
