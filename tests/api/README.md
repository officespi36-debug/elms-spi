# API checks of the AI chat

Needs the [Postman CLI](https://learning.postman.com/docs/postman-cli/postman-cli-installation/). The collections are files here; nothing is read from a Postman workspace.

| Command | What it checks |
| --- | --- |
| `powershell -ExecutionPolicy Bypass -File tests/api/run.ps1` | This computer: 33 requests as the seed student (ask, edit, pin, rename, search, save, rate, share, delete, and what must be refused) |
| `powershell -ExecutionPolicy Bypass -File tests/api/run.ps1 -Live` | spilms.tech: 15 requests as a visitor who is not signed in; every one must be refused or lead to the login page |

- Exit code 0 means every check passed.
- The local run needs MySQL, `student@elms.com` and one more student. It refuses a database that is not on this computer.
- It asks the AI one real question, which counts for that student's day. Everything it makes in the chat list it deletes again; one chat named SECRET stays with another student.
- Wait a minute between local runs: a student may send 12 questions a minute, and more give 429.
- The live run uses the chat number 999999999, which does not exist. Never put a real one there.
- Another PHP or port: `-Php C:\path\php.exe -Port 8190`.
