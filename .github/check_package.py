"""Check the installer before upload, or compare a previously published ZIP."""
import hashlib
import json
import os
from pathlib import Path
import re
import stat
import sys
from zipfile import ZipFile

docs = Path("docs")
assets = json.loads((docs / "RELEASE-ASSETS.json").read_text())
tag = assets["version"]
root = "gateway/easy_pay_gateway/"
entry = root + "EasyPayGateway.php"


def check(ok, message):
    if not ok:
        sys.exit(message)


check(re.fullmatch(r"v\d+\.\d+\.\d+(-rc\.\d+)?", tag), "Invalid version")
if os.getenv("GITHUB_REF_TYPE") == "tag":
    check(os.environ["GITHUB_REF_NAME"] == tag, "Tag differs from release metadata")
check(assets["prerelease"] is ("-rc." in tag), "Wrong prerelease flag")
check(assets["extract_to"] == "public/plugins/" and
      assets["install_directory"] == "public/plugins/" + root.rstrip("/"), "Wrong install path")
for doc in ("INSTALLATION.md", "COMPATIBILITY.md", f"RELEASE-{tag[1:]}.md"):
    check((docs / doc).read_text().strip(), f"Empty {doc}")


def payload(path):
    hashes = {}
    with ZipFile(path) as archive:
        for item in archive.infolist():
            name = item.filename
            check((name.startswith(root) or (item.is_dir() and root.startswith(name)))
                  and not set(name.rstrip("/").split("/")) & {"", ".", ".."}
                  and "\\" not in name and not stat.S_ISLNK(item.external_attr >> 16),
                  f"Unexpected path {name}")
            if item.is_dir():
                continue
            check(name not in hashes, f"Duplicate file {name}")
            hashes[name] = hashlib.sha256(archive.read(item)).hexdigest()
        version = re.search(rb"""['"]version['"]\s*=>\s*['"]([^'"]+)['"]""", archive.read(entry))
        check(version and version[1].decode() == tag[1:], "Wrong entry version")
    check(len(hashes) == assets["runtime_members"], "Unexpected file count")
    return hashes


dist = Path("dist")
installer = dist / assets["installer"]
check(installer.parent == dist and installer.suffix == ".zip", "Invalid installer name")
if not assets["prerelease"]:
    link = f"https://github.com/006IDC/v10-easypay-gateway-public/releases/download/{tag}/{installer.name}"
    for doc in (Path("README.md"), docs / "INSTALLATION.md"):
        check(link in doc.read_text(), f"Incorrect installer link in {doc}")
files = payload(installer)
if len(sys.argv) == 2:
    check(payload(sys.argv[1]) == files, "Published files differ from tagged build")
else:
    digest = hashlib.sha256(installer.read_bytes()).hexdigest()
    checksum = dist / assets["checksum_file"]
    check(checksum == dist / "SHA256SUMS.txt", "Unexpected checksum name")
    line = f"{digest}  {installer.name}\n"
    check(checksum.read_text() == line, "Incorrect SHA-256")
    manifest = {"version": tag, "installer": installer.name, "sha256": digest, "files": files}
    (dist / "manifest.json").write_text(json.dumps(manifest, indent=2, sort_keys=True) + "\n")
