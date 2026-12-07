"""Check real PDF text boxes, not just HTML, against the decorative frame."""
import sys
import xml.etree.ElementTree as ET

root = ET.parse(sys.argv[1]).getroot()
pages = list(root.iterfind(".//{*}page"))
assert len(pages) == 1, "Certificate must be one page"
page = pages[0]
height = float(page.attrib["height"])
width = float(page.attrib["width"])
assert width > height, "Expected landscape"
words = [(w.text or "", float(w.attrib["yMin"]) / height * 210,
          float(w.attrib["yMax"]) / height * 210)
         for w in page.iterfind(".//{*}word")]
assert words, "PDF must contain real text"
header = [w for w in words if w[1] < 31]
center = [w for w in words if 38 < w[1] < 146]
footer = [w for w in words if w[1] > 150]
assert any(w[0].upper() == "EVENTLY" for w in header), header
assert any(w[0].upper() == "CERTIFICATE" for w in header), header
assert any(w[0].upper() == "PARTICIPATION" for w in center), center
assert any(w[0].startswith("EV-") for w in footer), footer
assert all(a >= 9 and b <= 199 for _, a, b in words), "Text outside safe frame"
assert all((9 <= a and b <= 29.5) or (41 <= a and b <= 145) or (151 <= a and b <= 199)
           for _, a, b in words), "Text overlaps decorative separator or medal: " + repr(words)
print("Certificate text stays within header, content, and footer safe zones.")
