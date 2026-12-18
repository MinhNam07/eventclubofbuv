// Builds Report_final.docx from Report_final.md.
// Run from the project root:  node report_build/build.js
//
// Page and body settings are taken from the hand-formatted Word file (Report_final_v1.docx):
// A4; margins top 2.6 cm, bottom 2.4 cm, left/right 3.0 cm; Cambria 11.5 pt, justified,
// 6 pt after each paragraph, line spacing 1.15. Code uses Consolas on #EFEFEF.

const fs = require("fs");
const path = require("path");
const {
  Document, Packer, Paragraph, TextRun, ImageRun, Table, TableRow, TableCell, WidthType,
  AlignmentType, HeadingLevel, BorderStyle, ShadingType, LevelFormat, Header, PageNumber,
  TabStopType, TableOfContents, ExternalHyperlink, PageBreak,
} = require("docx");

const ROOT = path.resolve(__dirname, "..");
const SRC = path.join(ROOT, "Report_final.md");
const OUT = path.join(ROOT, "Report_final.docx");

const BODY = "Cambria", MONO = "Consolas";
const TEXT_W = 11906 - 2 * 1701;          // 8504 DXA = 15.0 cm
const IMG_W = 567;                          // px at 96 dpi = 15.0 cm
const GREY = "EFEFEF";

// ---------- text helpers ----------
// Curly quotes in prose (never inside code). Quotations use UK single quotes.
function smart(s) {
  return s
    .replace(/(^|[\s(\[])"/g, "$1‘")
    .replace(/"/g, "’")
    .replace(/(\w)'(\w)/g, "$1’$2")
    .replace(/(\w)'/g, "$1’")
    .replace(/(^|[\s(\[])'/g, "$1‘")
    .replace(/'/g, "’");
}

// Inline markdown: **bold**, `code`, *italic*, bare URLs.
function runs(text, base = {}) {
  const out = [];
  const re = /(\*\*[^*]+\*\*|`[^`]+`|\*[^*]+\*|https?:\/\/\S+[^\s.,)])/g;
  let last = 0, m;
  const plain = (t, extra = {}) => {
    if (t) out.push(new TextRun({ text: smart(t), font: BODY, ...base, ...extra }));
  };
  while ((m = re.exec(text))) {
    plain(text.slice(last, m.index));
    const tok = m[0];
    if (tok.startsWith("**")) {
      // bold may itself contain `code`
      for (const r of runs(tok.slice(2, -2), { ...base, bold: true })) out.push(r);
    } else if (tok.startsWith("`")) {
      out.push(new TextRun({ text: tok.slice(1, -1), font: MONO, size: base.codeSize || 20, bold: base.bold }));
    } else if (tok.startsWith("http")) {
      out.push(new ExternalHyperlink({ link: tok, children: [new TextRun({ text: tok, font: BODY, ...base, style: "Hyperlink" })] }));
    } else {
      plain(tok.slice(1, -1), { italics: true });
    }
    last = m.index + tok.length;
  }
  plain(text.slice(last));
  return out;
}

const body = (text, opts = {}) => new Paragraph({ children: runs(text), ...opts });

function codeBlock(lines) {
  return lines.map((line, i) => new Paragraph({
    children: [new TextRun({ text: line.length ? line : " ", font: MONO, size: 17 })],
    alignment: AlignmentType.LEFT,
    shading: { type: ShadingType.CLEAR, fill: GREY, color: "auto" },
    spacing: { before: i === 0 ? 60 : 0, after: i === lines.length - 1 ? 200 : 0, line: 240 },
    indent: { left: 113, right: 113 },
    keepNext: i < lines.length - 1,
    keepLines: true,
  }));
}

function image(file, caption) {
  const W = /Fig[1-3]_/.test(file) ? IMG_W : 472;   // screenshots 12.5 cm, diagrams 15 cm
  const buf = fs.readFileSync(path.join(ROOT, file));
  const w = buf.readUInt32BE(16), h = buf.readUInt32BE(20);   // PNG IHDR
  return [
    new Paragraph({
      children: [new ImageRun({ type: "png", data: buf, transformation: { width: W, height: Math.round(W * h / w) },
        altText: { title: caption, description: caption, name: path.basename(file) } })],
      alignment: AlignmentType.CENTER, spacing: { before: 120, after: 60 }, keepNext: true,
    }),
    captionPara(caption),
  ];
}

function captionPara(text) {
  return new Paragraph({ style: "Caption", children: runs(text, { italics: true }) });
}

// ---------- tables ----------
const RULE = { style: BorderStyle.SINGLE, size: 4, color: "888888" };
const HEAVY = { style: BorderStyle.SINGLE, size: 10, color: "000000" };
const NONE = { style: BorderStyle.NONE, size: 0, color: "FFFFFF" };

function table(rows, widths) {
  const n = rows.length;
  return new Table({
    width: { size: TEXT_W, type: WidthType.DXA },
    columnWidths: widths,
    rows: rows.map((cells, r) => new TableRow({
      tableHeader: r === 0,
      cantSplit: true,
      children: cells.map((c, i) => new TableCell({
        width: { size: widths[i], type: WidthType.DXA },
        shading: r === 0 ? { type: ShadingType.CLEAR, fill: GREY, color: "auto" } : undefined,
        margins: { top: 50, bottom: 50, left: 90, right: 90 },
        borders: {
          top: r === 0 ? HEAVY : NONE,
          bottom: r === 0 ? HEAVY : (r === n - 1 ? HEAVY : RULE),
          left: NONE, right: NONE,
        },
        children: [new Paragraph({
          children: runs(c, { size: 20, bold: r === 0, codeSize: 18 }),
          alignment: AlignmentType.LEFT, spacing: { after: 0, line: 252 },
        })],
      })),
    })),
  });
}

function widthsFor(header) {
  const key = header.join("|");
  if (key.startsWith("Use case step")) return [2000, 1750, 4754];
  if (key.startsWith("Covers")) return [4300, 4204];
  if (key.startsWith("ID")) return [720, 3330, 3654, 800];
  const each = Math.floor(TEXT_W / header.length);
  return header.map((_, i) => (i === header.length - 1 ? TEXT_W - each * (header.length - 1) : each));
}

// ---------- parse markdown ----------
const md = fs.readFileSync(SRC, "utf8").split("\n");

// Word count: prose of sections 1-6 (headings included), without code, tables,
// captions, image lines, the title block and the references.
function wordCount() {
  let inCode = false, counting = false, n = 0;
  for (const l of md) {
    if (l.startsWith("```")) { inCode = !inCode; continue; }
    if (inCode) continue;
    if (/^## \d/.test(l)) counting = true;
    if (l.startsWith("## References")) counting = false;
    if (!counting) continue;
    if (l.startsWith("|") || l.startsWith("![") || /^\*(Table|Figure) \d/.test(l)) continue;
    n += l.replace(/[#*`|>-]/g, " ").split(/\s+/).filter(Boolean).length;
  }
  return n;
}
const WORDS = wordCount();

const children = [];
let i = 0;

// Title page: everything up to the first "---".
{
  const title = md[0].replace(/^# /, "");
  children.push(new Paragraph({ children: [new TextRun({ text: title, font: BODY, size: 56, bold: true })],
    alignment: AlignmentType.LEFT, spacing: { before: 3600, after: 160 } }));
  i = 1;
  const meta = [];
  while (md[i] !== "---") { if (md[i].trim()) meta.push(md[i].trim()); i++; }
  i++;
  const [subtitle, ...details] = meta;
  children.push(new Paragraph({ children: [new TextRun({ text: subtitle.replace(/\*/g, ""), font: BODY, size: 30 })],
    alignment: AlignmentType.LEFT, spacing: { after: 2400 } }));
  for (const d of details) {
    const line = d.replace("{{WORDCOUNT}}", WORDS.toLocaleString("en-GB"));
    const [label, ...rest] = line.split(": ");
    const value = rest.join(": ");
    const valueRuns = /\[TODO/.test(value)
      ? [new TextRun({ text: value, font: BODY, bold: true, highlight: "yellow" })]
      : runs(value);
    children.push(new Paragraph({ children: [new TextRun({ text: label + ": ", font: BODY, bold: true }), ...valueRuns],
      alignment: AlignmentType.LEFT, spacing: { after: 80 } }));
  }
  children.push(new Paragraph({ children: [new PageBreak()] }));
  children.push(new Paragraph({ children: [new TextRun({ text: "Contents", font: BODY, size: 40, bold: true })],
    spacing: { after: 240 } }));
  children.push(new TableOfContents("Contents", { hyperlink: true, headingStyleRange: "1-2" }));
  children.push(new Paragraph({ children: [new PageBreak()] }));
}

let numberedRef = 0;
while (i < md.length) {
  const l = md[i];
  if (!l.trim()) { i++; continue; }

  if (l.startsWith("## ")) {
    children.push(new Paragraph({ heading: HeadingLevel.HEADING_1, children: [new TextRun({ text: smart(l.slice(3)) })] }));
    i++; continue;
  }
  if (l.startsWith("### ")) {
    children.push(new Paragraph({ heading: HeadingLevel.HEADING_2, children: [new TextRun({ text: smart(l.slice(4)) })] }));
    i++; continue;
  }
  if (l.startsWith("```")) {
    const lines = []; i++;
    while (!md[i].startsWith("```")) lines.push(md[i++]);
    i++;
    children.push(...codeBlock(lines));
    continue;
  }
  if (l.startsWith("![")) {
    const m = l.match(/^!\[(.*)\]\((.*)\)$/);
    children.push(...image(m[2], m[1]));
    i++; continue;
  }
  if (l.startsWith("|")) {
    const rows = [];
    while (i < md.length && md[i].startsWith("|")) {
      const cells = md[i].trim().replace(/^\||\|$/g, "").split("|").map((c) => c.trim());
      if (!cells.every((c) => /^-+$/.test(c))) rows.push(cells);
      i++;
    }
    children.push(table(rows, widthsFor(rows[0])));
    continue;
  }
  if (/^\*(Table) \d/.test(l)) {
    children.push(captionPara(l.slice(1, -1)));
    i++; continue;
  }
  if (/^- /.test(l)) {
    while (i < md.length && /^- /.test(md[i])) {
      children.push(new Paragraph({ children: runs(md[i].slice(2)), numbering: { reference: "bullets", level: 0 },
        spacing: { after: 80 } }));
      i++;
    }
    continue;
  }
  if (/^\d+\. /.test(l)) {
    const ref = "numbers";
    numberedRef++;
    while (i < md.length && /^\d+\. /.test(md[i])) {
      children.push(new Paragraph({ children: runs(md[i].replace(/^\d+\. /, "")),
        numbering: { reference: ref, level: 0, instance: numberedRef }, spacing: { after: 80 } }));
      i++;
    }
    continue;
  }
  // A bold label line that introduces a list stays with it.
  const next = md[i + 1] || "";
  const introducesList = /^(- |\d+\. )/.test(next) || (md[i + 2] || "").startsWith("|");
  const isReference = children.length && md.slice(0, i).some((x) => x.startsWith("## References"));
  children.push(new Paragraph({
    children: runs(l),
    keepNext: introducesList,
    alignment: isReference ? AlignmentType.LEFT : undefined,
    indent: isReference ? { left: 567, hanging: 567 } : undefined,
  }));
  i++;
}

// ---------- document ----------
const heading = (size, before, after) => ({
  run: { font: BODY, size, bold: true, color: "000000" },
  paragraph: { spacing: { before, after, line: 240 }, keepNext: true, keepLines: true, alignment: AlignmentType.LEFT },
});

const doc = new Document({
  creator: "CSCU9B3 student",
  title: "EC Shift Sign-up Website",
  hyphenation: { autoHyphenation: true, hyphenationZone: 357, consecutiveHyphenLimit: 2, doNotHyphenateCaps: true },
  styles: {
    default: {
      document: {
        run: { font: BODY, size: 24, color: "000000" },
        paragraph: { spacing: { after: 120, line: 276 }, alignment: AlignmentType.JUSTIFIED },
      },
      heading1: heading(40, 480, 160),
      heading2: heading(28, 280, 100),
    },
    paragraphStyles: [
      { id: "Caption", name: "Caption", basedOn: "Normal", quickFormat: true,
        run: { font: BODY, size: 20, italics: true, color: "333333" },
        paragraph: { alignment: AlignmentType.CENTER, spacing: { before: 60, after: 240 } } },
    ],
  },
  numbering: {
    config: [
      { reference: "bullets", levels: [{ level: 0, format: LevelFormat.BULLET, text: "•", alignment: AlignmentType.LEFT,
        style: { paragraph: { indent: { left: 397, hanging: 284 } } } }] },
      { reference: "numbers", levels: [{ level: 0, format: LevelFormat.DECIMAL, text: "%1.", alignment: AlignmentType.LEFT,
        style: { paragraph: { indent: { left: 397, hanging: 284 } } } }] },
    ],
  },
  sections: [{
    properties: {
      titlePage: true,
      page: {
        size: { width: 11906, height: 16838 },
        margin: { top: 1474, bottom: 1361, left: 1701, right: 1701, header: 737, footer: 708 },
      },
    },
    headers: {
      first: new Header({ children: [new Paragraph({ children: [] })] }),
      default: new Header({ children: [new Paragraph({
        tabStops: [{ type: TabStopType.RIGHT, position: TEXT_W }],
        alignment: AlignmentType.LEFT,
        children: [
          new TextRun({ text: "EC Shift Sign-up Website", font: BODY, size: 18, italics: true, color: "555555" }),
          new TextRun({ children: ["\t", PageNumber.CURRENT], font: BODY, size: 18, color: "555555" }),
        ],
      })] }),
    },
    children,
  }],
});

Packer.toBuffer(doc).then((buf) => {
  fs.writeFileSync(OUT, buf);
  console.log(`Wrote ${path.relative(ROOT, OUT)} (${WORDS} words of prose)`);
});
