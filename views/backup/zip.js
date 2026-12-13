// views/backup/zip.js — a minimal ZIP writer: files are stored, not compressed.
// Enough to hand several exports to the operator as one download.

const CRC_TABLE = Array.from({ length: 256 }, (_, n) => {
  let c = n;
  for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
  return c >>> 0;
});

function crc32(bytes) {
  let c = 0xffffffff;
  for (let i = 0; i < bytes.length; i++) c = CRC_TABLE[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}

// date and time of a ZIP entry, in the MS-DOS format
function dosDateTime(d) {
  return {
    time: (d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1),
    date: ((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate(),
  };
}

function record(size, fields) {
  const bytes = new Uint8Array(size);
  const view = new DataView(bytes.buffer);
  let at = 0;
  for (const [width, value] of fields) {
    if (width === 2) view.setUint16(at, value, true);
    else view.setUint32(at, value, true);
    at += width;
  }
  return bytes;
}

// Two entries never get the same name: "name.xls", "name (2).xls", …
function uniqueName(name, used) {
  const dot = name.lastIndexOf(".");
  const [base, ext] = dot > 0 ? [name.slice(0, dot), name.slice(dot)] : [name, ""];
  let candidate = name;
  for (let n = 2; used.has(candidate.toLowerCase()); n++) candidate = `${base} (${n})${ext}`;
  used.add(candidate.toLowerCase());
  return candidate;
}

/**
 * @param {{name: string, data: Uint8Array}[]} files
 * @returns {Uint8Array[]} the parts of the archive, to be given to a Blob
 */
export function zipParts(files, when = new Date()) {
  const encoder = new TextEncoder();
  const { time, date } = dosDateTime(when);
  const used = new Set();
  const body = [];
  const directory = [];
  let offset = 0;
  let directorySize = 0;

  for (const file of files) {
    const name = encoder.encode(uniqueName(file.name, used));
    const crc = crc32(file.data);
    const size = file.data.length;
    // 0x0800: the name is UTF-8
    const local = record(30, [[4, 0x04034b50], [2, 20], [2, 0x0800], [2, 0], [2, time], [2, date],
      [4, crc], [4, size], [4, size], [2, name.length], [2, 0]]);
    body.push(local, name, file.data);
    const central = record(46, [[4, 0x02014b50], [2, 20], [2, 20], [2, 0x0800], [2, 0], [2, time], [2, date],
      [4, crc], [4, size], [4, size], [2, name.length], [2, 0], [2, 0], [2, 0], [2, 0], [4, 0], [4, offset]]);
    directory.push(central, name);
    offset += local.length + name.length + size;
    directorySize += central.length + name.length;
  }

  const end = record(22, [[4, 0x06054b50], [2, 0], [2, 0], [2, files.length], [2, files.length],
    [4, directorySize], [4, offset], [2, 0]]);
  return [...body, ...directory, end];
}
