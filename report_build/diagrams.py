"""Draws Figures 1-3 as SVG, then renders each to PNG with headless Chrome.

Run: python3 report_build/diagrams.py
All diagrams use a 720px-wide canvas, the same width as the screenshots, so text
prints at the same size (14px is about 8.5pt when the figure fills the 15cm text width).
"""
import math, os, subprocess, pathlib

HERE = pathlib.Path(__file__).resolve().parent
OUT = HERE.parent / "Anh_report"
CHROME = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
FONT = "Helvetica Neue, Helvetica, Arial, sans-serif"
INK, LINE, FILL = "#111", "#333", "#f0f0f0"

def esc(s):
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")

def text(x, y, s, size=14, weight="normal", anchor="middle", style="normal", fill=INK):
    return (f'<text x="{x}" y="{y}" font-size="{size}" font-weight="{weight}" font-style="{style}" '
            f'text-anchor="{anchor}" fill="{fill}">{esc(s)}</text>')

def lines(x, y, rows, size=14, gap=18, **kw):
    return "".join(text(x, y + i * gap, r, size=size, **kw) for i, r in enumerate(rows))

def arrow(x1, y1, x2, y2, dashed=False):
    d = ' stroke-dasharray="5 4"' if dashed else ""
    return f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{LINE}" stroke-width="1.4"{d} marker-end="url(#ah)"/>'

def svg(w, h, body):
    return (f'<svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}" '
            f'font-family="{FONT}"><defs><marker id="ah" viewBox="0 0 10 10" refX="9" refY="5" '
            f'markerWidth="8" markerHeight="8" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" '
            f'fill="{LINE}"/></marker></defs><rect width="{w}" height="{h}" fill="#fff"/>{body}</svg>')

# ---------- Figure 1: architecture ----------
def fig1():
    b = []
    b.append(f'<rect x="10" y="70" width="150" height="96" rx="4" fill="{FILL}" stroke="{LINE}"/>')
    b.append(text(85, 106, "Web browser", 16, "bold"))
    b.append(lines(85, 128, ["HTML forms", "and links"]))
    b.append(f'<rect x="285" y="16" width="170" height="214" rx="4" fill="{FILL}" stroke="{LINE}"/>')
    b.append(text(370, 42, "Web server", 16, "bold"))
    b.append(text(370, 62, "Apache + PHP"))
    b.append(lines(370, 92, ["login.php", "activate.php", "events.php", "event.php",
                             "book.php", "my_bookings.php", "cancel.php"], gap=18, fill="#333"))
    # database cylinder
    x, w, top, bot = 585, 125, 76, 166
    b.append(f'<path d="M{x},{top} v{bot-top} a{w/2},12 0 0 0 {w},0 v-{bot-top}" fill="{FILL}" stroke="{LINE}"/>')
    b.append(f'<ellipse cx="{x+w/2}" cy="{top}" rx="{w/2}" ry="12" fill="{FILL}" stroke="{LINE}"/>')
    b.append(text(x + w / 2, 118, "MySQL", 16, "bold"))
    b.append(text(x + w / 2, 140, "ec_events"))
    # browser <-> server
    b.append(lines(222, 46, ["HTTP GET / POST", "form fields,", "session cookie"], size=14, gap=17))
    b.append(arrow(162, 100, 283, 100))
    b.append(arrow(283, 136, 162, 136))
    b.append(lines(222, 158, ["HTML page", "or redirect"], size=14, gap=17))
    # server <-> database
    b.append(lines(519, 46, ["SQL via PDO", "(prepared", "statements)"], size=14, gap=17))
    b.append(arrow(457, 100, 583, 100))
    b.append(arrow(583, 136, 457, 136))
    b.append(text(519, 158, "Result set"))
    return svg(720, 240, "".join(b))

# ---------- Figure 2: sequence ----------
def fig2():
    B, P, M = 70, 330, 630
    H = 600
    b = []
    for x, name in ((B, "Browser"), (P, "book.php"), (M, "MySQL")):
        b.append(f'<rect x="{x-60}" y="10" width="120" height="36" rx="4" fill="{FILL}" stroke="{LINE}"/>')
        b.append(text(x, 33, name, 15, "bold"))
        b.append(f'<line x1="{x}" y1="46" x2="{x}" y2="{H-10}" stroke="#999" stroke-width="1"/>')

    def msg(y, a, c, label, dashed=False):
        anchor_x = (a + c) / 2
        return arrow(a + (3 if c > a else -3), y, c - (3 if c > a else -3), y, dashed) + text(anchor_x, y - 7, label)

    def frame(y1, y2, x1, x2, tag, guard):
        r = [f'<rect x="{x1}" y="{y1}" width="{x2-x1}" height="{y2-y1}" fill="none" stroke="#666" stroke-width="1"/>',
             f'<path d="M{x1},{y1} h44 v16 l-6,6 h-38 z" fill="{FILL}" stroke="#666"/>',
             text(x1 + 20, y1 + 16, tag, 13, "bold"),
             text(x1 + 54, y1 + 16, guard, 13, anchor="start", style="italic", fill="#333")]
        return "".join(r)

    b.append(msg(85, B, P, "POST event_id, shift_ids[], CSRF token"))
    b.append(msg(125, P, M, "SELECT chosen shifts of this event"))
    b.append(msg(165, P, M, "SELECT member\u2019s overlapping shifts"))
    b.append(frame(182, 250, 22, 372, "opt", "[overlap found, not yet confirmed]"))
    b.append(msg(236, P, B, "Clash warning with “Confirm anyway”", dashed=True))
    b.append(msg(290, P, M, "BEGIN; SELECT … FOR UPDATE"))
    b.append(msg(330, P, M, "Per shift: held? COUNT confirmed"))
    b.append(frame(348, 586, 22, 698, "alt", "[every shift free and not already held]"))
    b.append(msg(400, P, M, "INSERT … ON DUPLICATE KEY UPDATE"))
    b.append(msg(438, P, M, "COMMIT"))
    b.append(msg(476, P, B, "Redirect: “Registration complete.”", dashed=True))
    b.append(f'<line x1="22" y1="494" x2="698" y2="494" stroke="#666" stroke-dasharray="4 4"/>')
    b.append(text(76, 511, "[a shift is full or already held]", 13, anchor="start", style="italic", fill="#333"))
    b.append(msg(538, P, M, "ROLLBACK"))
    b.append(msg(574, P, B, "Redirect: “… Nothing was booked.”", dashed=True))
    return svg(720, H, "".join(b))

# ---------- Figure 3: ER diagram ----------
TABLES = {
    "USERS":    (10, 10,  [("user_id", "int", "PK"), ("student_id", "varchar", "UK"),
                           ("password_hash", "varchar", "nullable"), ("full_name", "varchar", ""),
                           ("department", "varchar", "")]),
    "BOOKINGS": (410, 10, [("user_id", "int", "PK, FK"), ("shift_id", "int", "PK, FK"),
                           ("status", "enum", ""), ("booked_at", "datetime", ""),
                           ("cancelled_at", "datetime", ""), ("cancel_reason", "varchar", ""),
                           ("is_late", "tinyint", "")]),
    "EVENTS":   (10, 300, [("event_id", "int", "PK"), ("title", "varchar", ""),
                           ("description", "text", ""), ("location", "varchar", ""),
                           ("posted_at", "datetime", "")]),
    "SHIFTS":   (410, 300, [("shift_id", "int", "PK"), ("event_id", "int", "FK"),
                            ("start_at", "datetime", ""), ("end_at", "datetime", ""),
                            ("capacity", "int", "")]),
}
TW, HDR, ROW = 300, 28, 24

def table(name, x, y, rows):
    h = HDR + ROW * len(rows)
    r = [f'<rect x="{x}" y="{y}" width="{TW}" height="{h}" fill="#fff" stroke="{LINE}"/>',
         f'<rect x="{x}" y="{y}" width="{TW}" height="{HDR}" fill="#e4e4e4" stroke="{LINE}"/>',
         text(x + TW / 2, y + 19, name, 14, "bold")]
    for i, (col, typ, key) in enumerate(rows):
        ry = y + HDR + ROW * i
        if i % 2:
            r.append(f'<rect x="{x+0.5}" y="{ry}" width="{TW-1}" height="{ROW}" fill="#f7f7f7"/>')
        weight = "bold" if "PK" in key else "normal"
        r.append(text(x + 10, ry + 17, col, 14, weight, anchor="start"))
        r.append(text(x + 150, ry + 17, typ, 14, anchor="start", fill="#444"))
        r.append(text(x + 230, ry + 17, key, 13, anchor="start", fill="#444"))
    return "".join(r)

def end_mark(x, y, dx, dy, kind):
    """Draw a cardinality mark at entity edge (x, y); (dx, dy) points out of the entity along the line."""
    px, py = -dy, dx  # perpendicular
    out = []
    def bar(t):
        cx, cy = x + dx * t, y + dy * t
        out.append(f'<line x1="{cx+px*8}" y1="{cy+py*8}" x2="{cx-px*8}" y2="{cy-py*8}" stroke="{LINE}" stroke-width="1.4"/>')
    def crow():
        tx, ty = x + dx * 16, y + dy * 16
        for s in (-9, 0, 9):
            out.append(f'<line x1="{tx}" y1="{ty}" x2="{x+px*s}" y2="{y+py*s}" stroke="{LINE}" stroke-width="1.4"/>')
    def circle(t):
        out.append(f'<circle cx="{x+dx*t}" cy="{y+dy*t}" r="5" fill="#fff" stroke="{LINE}" stroke-width="1.4"/>')
    if kind == "one":        # exactly one
        bar(8); bar(14)
    elif kind == "many0":    # zero or many
        crow(); circle(23)
    elif kind == "many1":    # one or many
        crow(); bar(21)
    return "".join(out)

def fig3():
    b = [table(n, *v) for n, v in TABLES.items()]
    # USERS 1 -- 0..* BOOKINGS (horizontal at y=60)
    y = 62
    b.append(f'<line x1="310" y1="{y}" x2="410" y2="{y}" stroke="{LINE}" stroke-width="1.4"/>')
    b.append(end_mark(310, y, 1, 0, "one") + end_mark(410, y, -1, 0, "many0"))
    b.append(text(360, y - 10, "makes", 13, style="italic", fill="#333"))
    # SHIFTS 1 -- 0..* BOOKINGS (vertical at x=560)
    bt = 10 + HDR + ROW * 7
    b.append(f'<line x1="560" y1="{bt}" x2="560" y2="300" stroke="{LINE}" stroke-width="1.4"/>')
    b.append(end_mark(560, bt, 0, 1, "many0") + end_mark(560, 300, 0, -1, "one"))
    b.append(text(572, (bt + 300) / 2 + 5, "is booked in", 13, anchor="start", style="italic", fill="#333"))
    # EVENTS 1 -- 1..* SHIFTS (horizontal at y=360)
    y = 352
    b.append(f'<line x1="310" y1="{y}" x2="410" y2="{y}" stroke="{LINE}" stroke-width="1.4"/>')
    b.append(end_mark(310, y, 1, 0, "one") + end_mark(410, y, -1, 0, "many1"))
    b.append(text(360, y - 10, "is split into", 13, style="italic", fill="#333"))
    return svg(720, 460, "".join(b))

def render(name, svg_text, w, h):
    src = HERE / f"{name}.html"
    src.write_text(f"<!DOCTYPE html><html><body style='margin:0'>{svg_text}</body></html>", encoding="utf-8")
    png = OUT / f"{name}.png"
    subprocess.run([CHROME, "--headless=new", "--disable-gpu", "--hide-scrollbars",
                    "--force-device-scale-factor=3", f"--window-size={w},{h}",
                    f"--screenshot={png}", src.as_uri()], check=True, capture_output=True)
    src.unlink()
    print(png)

if __name__ == "__main__":
    render("Fig1_architecture", fig1(), 720, 240)
    render("Fig2_sequence", fig2(), 720, 600)
    render("Fig3_er_diagram", fig3(), 720, 460)
