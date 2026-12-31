PDF.js 6.5.438 (legacy build)
https://github.com/mozilla/pdf.js, Apache License 2.0

How to update
1. Download the package pdfjs-dist of the new version from the npm registry and unpack it.
2. Copy these files, and rename the two scripts to .js, because some web servers send .mjs with a type that browsers refuse:
   legacy/build/pdf.min.mjs        -> pdf.min.js
   legacy/build/pdf.worker.min.mjs -> pdf.worker.min.js
   cmaps, iccs, standard_fonts, wasm, LICENSE
3. Set the new version in thirdpartylibs.xml and in this file.
4. Run the browser tests. The colours and sizes of the text layer are in styles.css (.qexh-textlayer).

Nothing in the files was changed.
