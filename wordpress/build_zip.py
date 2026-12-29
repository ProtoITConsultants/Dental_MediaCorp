"""Packs wordpress/dmc into the file to upload in Appearance > Themes > Add New > Upload Theme.
   py wordpress/build_zip.py <output.zip>"""
import os, sys, zipfile
T = os.path.join(os.path.dirname(os.path.abspath(__file__)), "dmc")
with zipfile.ZipFile(sys.argv[1], "w", zipfile.ZIP_DEFLATED, compresslevel=9) as z:
    for d, _, fs in os.walk(T):
        for f in sorted(fs):
            p = os.path.join(d, f); z.write(p, "dmc/" + os.path.relpath(p, T).replace(os.sep, "/"))
print(os.path.getsize(sys.argv[1]) // 1024, "KB")
