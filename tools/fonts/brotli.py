"""Minimal brotli shim for fontTools: compresses/decompresses with Node's built-in zlib brotli."""
import subprocess
MODE_GENERIC, MODE_TEXT, MODE_FONT = 0, 1, 2
_JS = "const z=require('zlib');const c=[];process.stdin.on('data',d=>c.push(d));process.stdin.on('end',()=>{const b=Buffer.concat(c);const m=process.argv[1];process.stdout.write(m==='c'?z.brotliCompressSync(b,{params:{[z.constants.BROTLI_PARAM_QUALITY]:11,[z.constants.BROTLI_PARAM_MODE]:z.constants.BROTLI_MODE_FONT,[z.constants.BROTLI_PARAM_SIZE_HINT]:b.length}}):z.brotliDecompressSync(b));});"
def _run(mode, data):
    return subprocess.run(['node', '-e', _JS, mode], input=bytes(data), stdout=subprocess.PIPE, check=True).stdout
def compress(data, mode=MODE_GENERIC, quality=11, lgwin=22, lgblock=0): return _run('c', data)
def decompress(data): return _run('d', data)
error = Exception
