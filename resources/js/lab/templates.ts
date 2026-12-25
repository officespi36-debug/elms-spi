export const CODE_TEMPLATES = {
  python: `scores = [85, 92, 78, 95, 88]

total = sum(scores)
print("Total:", total)
print("Average:", total / len(scores))
`,
  c: `#include <stdio.h>

int main() {
    int scores[] = {85, 92, 78, 95, 88};
    int n = sizeof(scores) / sizeof(scores[0]);
    int sum = 0;

    for (int i = 0; i < n; i++) {
        sum += scores[i];
    }

    printf("Total: %d\\n", sum);
    printf("Average: %.2f\\n", (double)sum / n);
    return 0;
}
`,
  php: `<?php

function average(array $scores): float
{
    return round(array_sum($scores) / count($scores), 2);
}

echo "Average: ", average([85, 92, 78, 95, 88]), "\\n";
`,
  javascript: `const scores = [85, 92, 78, 95, 88]
const total = scores.reduce((sum, score) => sum + score, 0)

console.log('Total:', total)
console.log('Average:', total / scores.length)
`,
  sql: `-- Tables: students(id, name, major, year), courses(id, title, credits),
--         enrollments(student_id, course_id, score)
SELECT s.name, c.title, e.score
FROM enrollments e
JOIN students s ON s.id = e.student_id
JOIN courses c ON c.id = e.course_id
ORDER BY e.score DESC;
`,
}

export const DIAGRAM_TEMPLATES = [
  {
    id: 'erd', name: 'ERD',
    source: `erDiagram
    STUDENT ||--o{ ENROLLMENT : has
    COURSE ||--o{ ENROLLMENT : has
    STUDENT {
        int id PK
        string name
        string major
    }
    COURSE {
        int id PK
        string title
        int credits
    }
    ENROLLMENT {
        int student_id FK
        int course_id FK
        float score
    }
`,
  },
  {
    id: 'uml', name: 'UML',
    source: `classDiagram
    class User {
        +int id
        +string name
        +login()
    }
    class Student {
        +string major
        +enroll(course)
    }
    class Teacher {
        +grade(submission)
    }
    User <|-- Student
    User <|-- Teacher
`,
  },
  {
    id: 'dfd', name: 'DFD',
    source: `flowchart LR
    student[Student]
    teacher[Teacher]
    submit((1.0 Submit assignment))
    grade((2.0 Grade assignment))
    store[(Submissions)]

    student -- file --> submit
    submit -- submission --> store
    store -- submission --> grade
    teacher -- score --> grade
    grade -- result --> student
`,
  },
  {
    id: 'flowchart', name: 'Flowchart',
    source: `flowchart TD
    start([Start]) --> input[/Enter score/]
    input --> check{Score >= 50?}
    check -- Yes --> pass[Passed]
    check -- No --> review[Review the lesson]
    pass --> finish([End])
    review --> finish
`,
  },
]

