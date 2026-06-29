# fit-ipp-ippcode-parser

> A lexical/syntactic analyser that converts IPPcode21 assembly into XML (PHP).

## Overview
A **PHP** front-end for a small assembly-like language, **IPPcode21** (course **IPP – Principles of Programming Languages**, project 1). `parse.php` reads source from stdin, performs **lexical and syntactic analysis**, reports the proper error codes on malformed input, and on success emits a structured **XML** representation of the program on stdout.

This pairs with [the interpreter](https://github.com/xolinator/fit-ipp-ippcode-interpreter), which executes the produced XML.

## Files
- `parse.php` — the analyser
- `rozsireni/` — extensions
- `readme1.pdf` — documentation

## Tech
PHP 7.4, regular expressions, XML generation.

## Run
```sh
php parse.php < program.IPPcode21 > program.xml
```

---

*Coursework from FIT VUT / BUT Brno — Faculty of Information Technology. Author: Oliver Golec (`xgolec00`).*
