#!/bin/sh
# Build Report_final.docx, let Word fill in the table of contents, and export Report_final.pdf.
# The "dirty" flags are removed first so Word does not ask to update fields every time the file is opened.
set -e
cd "$(dirname "$0")/.."
node report_build/build.js
python3 - <<'PY'
import zipfile, shutil
src = 'Report_final.docx'; tmp = 'Report_final.tmp.docx'
with zipfile.ZipFile(src) as zin, zipfile.ZipFile(tmp, 'w', zipfile.ZIP_DEFLATED) as zout:
    for item in zin.infolist():
        if item.filename.endswith('/'):
            continue
        data = zin.read(item.filename)
        if item.filename == 'word/document.xml':
            data = data.replace(b' w:dirty="true"', b'')
        zout.writestr(item, data)
shutil.move(tmp, src)
PY
DOCX="$PWD/Report_final.docx"; PDF="$PWD/Report_final.pdf"
osascript <<OSA
with timeout of 300 seconds
  set target to (POSIX file "$DOCX") as text
  tell application "Microsoft Word"
    open file target
    set d to active document
    if (full name of d) is not target then error "Word did not bring Report_final.docx to the front"
    update table of contents 1 of d
    save d
    save as d file name "$PDF" file format format PDF
    close d saving no
  end tell
end timeout
OSA
echo "Wrote Report_final.docx and Report_final.pdf"
