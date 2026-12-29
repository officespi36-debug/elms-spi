// The C interpreter knows a little less than a real compiler. What students and the AI often write is put in words
// it knows, line by line, so that error messages keep their line numbers.
export const toRunnableC = (code: string) => code
  .replace(/^[ \t]*#[ \t]*include[ \t]*<stdbool\.h>.*$/gm, '')
  .replace(/(\w\s*)\(\s*void\s*\)/g, '$1()')
  .replace(/\bputs\s*\(([^;\n]*)\)\s*;/g, 'printf("%s\\n", $1);')
  // Whole numbers of every size are printed as %d, and doubles as %f. Only inside texts: "n % limit" is a sum.
  .replace(/"(?:\\.|[^"\\\n])*"/g, text => text
    .replace(/%([-+ 0#]*\d*(?:\.\d+)?)(?:ll|l|h|z)([dius])/g, (_, width, kind) => `%${width}${kind === 'i' ? 'd' : kind}`)
    .replace(/%([-+ 0#]*\d*(?:\.\d+)?)l([fge])/g, '%$1$2'))
  // A char holds only plain letters there: Khmer goes through as its number and comes back on the way out.
  .replace(/[^\x00-\x7f]/g, letter => `~u${letter.charCodeAt(0).toString(16).padStart(4, '0')}~`)

export const fromRunnableC = (text: string) => text.replace(/~u([0-9a-f]{4})~/g, (_, number) => String.fromCharCode(parseInt(number, 16)))

/** Whether the interpreter can run this program at all. */
export const runsAsC = (code: string) => /\bmain\s*\(/.test(code)
  && !/\b(?:struct|enum|union|malloc|calloc|realloc|FILE|scanf|gets|fgets|getchar)\b|\bchar\s*\*\s*\w+\s*\[/.test(code)
  && [...code.matchAll(/^\s*#\s*include\s*[<"]([^>"]+)[>"]/gm)].every(row => ['stdio.h', 'math.h', 'string.h', 'ctype.h', 'stdlib.h', 'time.h', 'stdbool.h'].includes(row[1]))
