const {
  Document, Packer, Paragraph, TextRun, HeadingLevel, AlignmentType,
  PageBreak, Table, TableRow, TableCell, WidthType, BorderStyle,
  TableOfContents, ShadingType, VerticalAlign, convertInchesToTwip,
  LevelFormat, UnderlineType
} = require("docx");
const fs = require("fs");

// ─── Helpers ───────────────────────────────────────────────────────────────

const FONT = "Times New Roman";
const FONT_SIZE = 24; // half-points → 12pt
const FONT_SIZE_SMALL = 22; // 11pt
const LINE_SPACING = { line: 480, lineRule: "auto" }; // double-space

function heading1(text) {
  return new Paragraph({
    text,
    heading: HeadingLevel.HEADING_1,
    alignment: AlignmentType.LEFT,
    spacing: { before: 360, after: 200 },
    run: { font: FONT, bold: true, size: 28 }
  });
}

function heading2(text) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, bold: true, size: FONT_SIZE })],
    spacing: { before: 280, after: 160 },
    alignment: AlignmentType.LEFT
  });
}

function heading3(text) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, bold: true, size: FONT_SIZE })],
    spacing: { before: 200, after: 120 },
    alignment: AlignmentType.LEFT
  });
}

function body(text, opts = {}) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, size: FONT_SIZE, ...opts })],
    spacing: { before: 0, after: 200, line: 480, lineRule: "auto" },
    alignment: AlignmentType.JUSTIFIED,
    indent: { firstLine: convertInchesToTwip(0.5) }
  });
}

function bodyBullet(text, bold = false) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, size: FONT_SIZE, bold })],
    spacing: { before: 0, after: 160, line: 480, lineRule: "auto" },
    alignment: AlignmentType.JUSTIFIED,
    bullet: { level: 0 }
  });
}

function bodySubBullet(text, bold = false) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, size: FONT_SIZE, bold })],
    spacing: { before: 0, after: 120, line: 480, lineRule: "auto" },
    alignment: AlignmentType.JUSTIFIED,
    bullet: { level: 1 }
  });
}

function numberedItem(label, description, bold = false) {
  return new Paragraph({
    children: [
      new TextRun({ text: label + " ", font: FONT, size: FONT_SIZE, bold: true }),
      new TextRun({ text: description, font: FONT, size: FONT_SIZE })
    ],
    spacing: { before: 0, after: 200, line: 480, lineRule: "auto" },
    alignment: AlignmentType.JUSTIFIED,
    indent: { left: convertInchesToTwip(0.5) }
  });
}

function centeredBold(text, size = 28) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, bold: true, size })],
    alignment: AlignmentType.CENTER,
    spacing: { before: 240, after: 240 }
  });
}

function centeredNormal(text, size = FONT_SIZE) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, size })],
    alignment: AlignmentType.CENTER,
    spacing: { before: 160, after: 160 }
  });
}

function pageBreak() {
  return new Paragraph({ children: [new PageBreak()] });
}

function figCaption(text) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, size: FONT_SIZE_SMALL, italics: true })],
    alignment: AlignmentType.CENTER,
    spacing: { before: 120, after: 240 }
  });
}

function tableCaption(text) {
  return new Paragraph({
    children: [new TextRun({ text, font: FONT, size: FONT_SIZE_SMALL, italics: true })],
    alignment: AlignmentType.CENTER,
    spacing: { before: 240, after: 120 }
  });
}

function figPlaceholder(figNum, label) {
  return new Table({
    width: { size: 100, type: WidthType.PERCENTAGE },
    rows: [
      new TableRow({
        children: [
          new TableCell({
            children: [
              new Paragraph({
                children: [new TextRun({
                  text: `[Figure (${figNum}): ${label}]`,
                  font: FONT, size: FONT_SIZE, italics: true, color: "666666"
                })],
                alignment: AlignmentType.CENTER,
                spacing: { before: 280, after: 280 }
              })
            ],
            shading: { type: ShadingType.SOLID, color: "F0F0F0" },
            margins: { top: 280, bottom: 280, left: 280, right: 280 }
          })
        ]
      })
    ]
  });
}

function makeTable(headers, rows, caption) {
  const headerRow = new TableRow({
    children: headers.map(h =>
      new TableCell({
        children: [new Paragraph({
          children: [new TextRun({ text: h, font: FONT, size: FONT_SIZE, bold: true })],
          alignment: AlignmentType.CENTER
        })],
        shading: { type: ShadingType.SOLID, color: "D9D9D9" },
        verticalAlign: VerticalAlign.CENTER,
        margins: { top: 100, bottom: 100, left: 120, right: 120 }
      })
    ),
    tableHeader: true
  });

  const dataRows = rows.map(row =>
    new TableRow({
      children: row.map(cell =>
        new TableCell({
          children: [new Paragraph({
            children: [new TextRun({ text: cell, font: FONT, size: FONT_SIZE_SMALL })],
            alignment: AlignmentType.CENTER
          })],
          verticalAlign: VerticalAlign.CENTER,
          margins: { top: 80, bottom: 80, left: 120, right: 120 }
        })
      )
    })
  );

  return [
    ...(caption ? [tableCaption(caption)] : []),
    new Table({
      width: { size: 100, type: WidthType.PERCENTAGE },
      rows: [headerRow, ...dataRows]
    })
  ];
}

// ─── Document Sections ─────────────────────────────────────────────────────

const children = [];

// ══════════════════════════════════════════════
// COVER PAGE
// ══════════════════════════════════════════════
children.push(
  new Paragraph({ spacing: { before: 1440, after: 0 } }),
  centeredBold("Mind Your Password", 36),
  new Paragraph({ spacing: { before: 720, after: 0 } }),
  centeredNormal("Abdallah Mohammad Ahmad AlQaisi          2211307"),
  centeredNormal("Laith Mohannad Mohammad Jabeeti          2213657"),
  centeredNormal("Zaineh Tahseen Kamal Hameed          0221598"),
  new Paragraph({ spacing: { before: 1440, after: 0 } }),
  centeredNormal("CYBER SECURITY DEPARTMENT"),
  centeredNormal("KING ABDULLAH II SCHOOL OF INFORMATION TECHNOLOGY"),
  centeredNormal("THE UNIVERSITY OF JORDAN"),
  centeredNormal("MAY 2026"),
  pageBreak()
);

// ══════════════════════════════════════════════
// SUPERVISOR PAGE  (page ii)
// ══════════════════════════════════════════════
children.push(
  new Paragraph({ spacing: { before: 1440, after: 0 } }),
  centeredBold("Mind Your Password", 36),
  new Paragraph({ spacing: { before: 720, after: 0 } }),
  centeredNormal("Abdallah Mohammad Ahmad AlQaisi - 2211307"),
  centeredNormal("Laith Mohannad Mohammad Jabeeti - 2213657"),
  centeredNormal("Zaineh Tahseen Kamal Hameed - 0221598"),
  new Paragraph({ spacing: { before: 1440, after: 0 } }),
  centeredNormal("Project Supervisor: Dr. Nabeel Al-Assaf"),
  pageBreak()
);

// ══════════════════════════════════════════════
// ABSTRACT  (page iii)
// ══════════════════════════════════════════════
children.push(
  centeredBold("ABSTRACT", 28),
  body(
    "Mind Your Password is a fully implemented web-based system designed to help users understand how strong or weak their passwords are. " +
    "Many people still use easy or repeated passwords without realising how risky this is, especially with the increasing frequency of online attacks. " +
    "The platform provides an interactive password testing page where registered users can submit any password and instantly receive a strength rating " +
    "with detailed, actionable feedback. The goal is not only to evaluate the password but also to educate users on how to create stronger credentials " +
    "following well-known security practices such as ISO 27001 and NIST SP 800-63 guidelines."
  ),
  body(
    "The system is built using HTML5, CSS3, and JavaScript for the front-end interface, while PHP 8.2 handles all server-side logic. " +
    "A custom password-evaluation engine is implemented in both PHP (includes/password_checker.php) and Python 3 (python/check_password.py), " +
    "applying scoring rules based on length, character variety, common-password detection, repeated characters, and sequential patterns. " +
    "A MySQL 8.0 database stores four tables: users, password_tests, log, and tickets. " +
    "The application is containerised with Docker and Docker Compose, using an Apache web server. " +
    "The platform is designed to be easy to use and suitable for anyone, even people with very limited technical knowledge. " +
    "By providing direct feedback, a historical test log, and a built-in support ticket system, Mind Your Password helps users develop stronger password habits in their daily digital lives."
  ),
  pageBreak()
);

// ══════════════════════════════════════════════
// ACKNOWLEDGMENTS  (page iv)
// ══════════════════════════════════════════════
children.push(
  centeredBold("ACKNOWLEDGMENTS", 28),
  body(
    "After thanking God for everything, we would like to thank our graduation supervisor (Dr. Nabeel Al-Assaf), " +
    "who guided us throughout this project (Mind Your Password) and encouraged us to conduct thorough research " +
    "to deepen our knowledge and understanding."
  ),
  body(
    "We would also like to thank our parents and friends who supported us in finalising this project within a limited period of time."
  ),
  pageBreak()
);

// ══════════════════════════════════════════════
// CONTENTS  (pages v–vi)
// ══════════════════════════════════════════════
children.push(centeredBold("CONTENTS", 28));
const toc = [
  ["ABSTRACT", "iii"],
  ["ACKNOWLEDGMENTS", "iv"],
  ["CONTENTS", "v"],
  ["LIST OF TABLES", "vii"],
  ["LIST OF FIGURES", "viii"],
  ["LIST OF SYMBOLS AND ABBREVIATIONS", "ix"],
  ["Chapter One: Introduction", "1"],
  ["    1.1  Preamble", "1"],
  ["    1.2  Project Motivation", "2"],
  ["    1.3  Problem Statement", "2"],
  ["    1.4  Project Aim and Objectives", "2"],
  ["    1.5  Project Scope", "3"],
  ["    1.6  Project Software and Hardware Requirements", "4"],
  ["    1.7  Project Limitations", "5"],
  ["    1.8  Project Expected Output", "5"],
  ["    1.9  Project Schedule", "6"],
  ["    1.10 Report Outline", "6"],
  ["Chapter Two: Related Existing Systems", "8"],
  ["    2.1  Introduction", "8"],
  ["    2.2  Existing Systems", "8"],
  ["    2.3  Overall Problems of Existing Systems", "9"],
  ["    2.4  Overall Solution Approach", "10"],
  ["    2.5  Summary", "11"],
  ["Chapter Three: System Requirements Engineering and Analysis", "12"],
  ["    3.1  Introduction", "12"],
  ["    3.2  Feasibility Study", "12"],
  ["    3.3  Requirements Elicitation Techniques", "17"],
  ["    3.4  Targeted Users", "19"],
  ["    3.5  Functional Requirements Definition", "19"],
  ["    3.6  Functional Requirements Specification", "22"],
  ["    3.7  Non-Functional Requirements", "25"],
  ["    3.8  Summary", "25"],
  ["Chapter Four: System Design", "26"],
  ["    4.1  Introduction", "26"],
  ["    4.2  Context Diagram", "26"],
  ["    4.3  Data Flow Diagram (DFD)", "27"],
  ["    4.4  Entity Relationship Diagram (ERD)", "28"],
  ["    4.5  UML Use Case Diagram", "29"],
  ["    4.6  UML Sequence Diagram", "30"],
  ["    4.7  UML Class Diagram", "34"],
  ["    4.8  Summary", "34"],
];
toc.forEach(([title, page]) => {
  const isBold = !title.startsWith("    ");
  children.push(new Paragraph({
    children: [
      new TextRun({ text: title, font: FONT, size: FONT_SIZE, bold: isBold }),
      new TextRun({ text: "\t" + page, font: FONT, size: FONT_SIZE, bold: isBold })
    ],
    spacing: { before: 60, after: 60 },
    tabStops: [{ type: "right", position: convertInchesToTwip(5.5) }]
  }));
});
children.push(pageBreak());

// ══════════════════════════════════════════════
// LIST OF TABLES  (page vii)
// ══════════════════════════════════════════════
children.push(centeredBold("LIST OF TABLES", 28));
const listOfTables = [
  ["Table 1", "Software requirements for Mind Your Password", "4"],
  ["Table 2", "Hardware requirements for Mind Your Password", "4"],
  ["Table 3", "Project Schedule Management", "6"],
  ["Table 4", "Personal Costs", "13"],
  ["Table 5", "New Hardware and Software", "13"],
  ["Table 6", "Tangible Benefits", "14"],
  ["Table 7", "Payback Analysis", "15"],
  ["Table 8", "Non-Functional Requirements", "25"],
];
listOfTables.forEach(([num, title, page]) => {
  children.push(new Paragraph({
    children: [
      new TextRun({ text: num, font: FONT, size: FONT_SIZE }),
      new TextRun({ text: "\t" + title, font: FONT, size: FONT_SIZE }),
      new TextRun({ text: "\t" + page, font: FONT, size: FONT_SIZE })
    ],
    spacing: { before: 80, after: 80 },
    tabStops: [
      { type: "left", position: convertInchesToTwip(1.0) },
      { type: "right", position: convertInchesToTwip(5.5) }
    ]
  }));
});
children.push(pageBreak());

// ══════════════════════════════════════════════
// LIST OF FIGURES  (page viii)
// ══════════════════════════════════════════════
children.push(centeredBold("LIST OF FIGURES", 28));
const listOfFigs = [
  ["Fig. 1", "Gantt Chart for Mind Your Password", "6"],
  ["Fig. 2", "Software Development Life Cycle (SDLC)", "17"],
  ["Fig. 3", "Context Level Diagram", "26"],
  ["Fig. 4", "Data Flow Diagram (DFD)", "27"],
  ["Fig. 5", "Entity Relationship Diagram (ERD)", "28"],
  ["Fig. 6", "Use Case Diagram", "29"],
  ["Fig. 7", "Admin Login Sequence Diagram", "30"],
  ["Fig. 8", "Admin Logout Sequence Diagram", "31"],
  ["Fig. 9", "User Login Sequence Diagram", "32"],
  ["Fig. 10", "User Logout Sequence Diagram", "33"],
  ["Fig. 11", "UML Class Diagram", "34"],
];
listOfFigs.forEach(([num, title, page]) => {
  children.push(new Paragraph({
    children: [
      new TextRun({ text: num, font: FONT, size: FONT_SIZE }),
      new TextRun({ text: "\t" + title, font: FONT, size: FONT_SIZE }),
      new TextRun({ text: "\t" + page, font: FONT, size: FONT_SIZE })
    ],
    spacing: { before: 80, after: 80 },
    tabStops: [
      { type: "left", position: convertInchesToTwip(1.0) },
      { type: "right", position: convertInchesToTwip(5.5) }
    ]
  }));
});
children.push(pageBreak());

// ══════════════════════════════════════════════
// LIST OF SYMBOLS AND ABBREVIATIONS  (page ix)
// ══════════════════════════════════════════════
children.push(centeredBold("LIST OF SYMBOLS AND ABBREVIATIONS", 28));
children.push(...makeTable(
  ["Abbreviation", "Full Form"],
  [
    ["CPU", "Central Processing Unit"],
    ["RAM", "Random Access Memory"],
    ["JOD", "Jordanian Dinar"],
    ["HR", "Hours"],
    ["ROI", "Return on Investment"],
    ["SDLC", "System Development Life Cycle"],
    ["NFR", "Non-Functional Requirement"],
    ["DFD", "Data Flow Diagram"],
    ["GUI", "Graphical User Interface"],
    ["PHP", "Hypertext Preprocessor"],
    ["SQL", "Structured Query Language"],
    ["MYP", "Mind Your Password"],
    ["NIST", "National Institute of Standards and Technology"],
    ["ISO", "International Organisation for Standardisation"],
  ],
  null
));
children.push(pageBreak());

// ══════════════════════════════════════════════
// CHAPTER ONE: INTRODUCTION
// ══════════════════════════════════════════════
children.push(
  heading1("1.  Chapter One: Introduction"),
  heading2("1.1 Preamble:"),
  body(
    "In today's world, people rely on online accounts for almost everything — social media, banking, studying, and work. " +
    "Because of this, passwords have become one of the primary means of protecting personal information. " +
    "Even with well-known security risks, many users still choose weak or predictable passwords because they are easy to remember. " +
    "This behaviour increases the chances of accounts being compromised. Mind Your Password was created to address this problem " +
    "by offering a simple and practical tool that allows users to test how strong their password is and understand exactly why " +
    "certain passwords are unsafe. By providing clear, actionable feedback, the system encourages better habits and helps reduce " +
    "common mistakes related to password choice."
  ),
  heading2("1.2 Project Motivation:"),
  body(
    "The motivation for this project comes from observing how frequently people repeat the same mistakes when creating passwords. " +
    "Many users are unaware of the rules for constructing a strong password, and even when they know these rules, they sometimes " +
    "disregard them because no one explains why those rules matter. Most awareness campaigns are not interactive, so users do not " +
    "feel engaged or motivated to change their behaviour. Mind Your Password was built to make the learning process more direct " +
    "and practical. When users enter a password and immediately see why it is weak and how to improve it, they understand the " +
    "risk more concretely. The goal is to help people build safer digital habits through a simple, friendly, and interactive platform."
  ),
  heading2("1.3 Problem Statement:"),
  body(
    "The primary problem is that people continue to use weak passwords despite being aware of the risks. Current password-strength " +
    "meters on many websites display only a colour bar without explaining what is wrong or how to fix the password. This leaves " +
    "users confused and encourages them to choose something convenient rather than secure. Another issue is the lack of guidance " +
    "aligned with recognised standards such as ISO 27001 or NIST SP 800-63, which address password length, character diversity, " +
    "and avoidance of predictable patterns. Mind Your Password solves these problems by providing meaningful, standards-aligned " +
    "explanations instead of a simple 'weak' or 'strong' label, and by recording each test so users can track their improvement over time."
  ),
  heading2("1.4 Project Aim and Objectives:"),
  body(
    "The aim of Mind Your Password is to deliver an easy-to-use system that helps users understand and improve their passwords. " +
    "The project focuses on making password evaluation simple, interactive, and educational. The objectives achieved include: " +
    "developing a password-evaluation engine implemented in both PHP 8.2 and Python 3; displaying a visual strength indicator " +
    "(Very Weak, Weak, Medium, Strong, Very Strong); providing direct improvement tips per test; storing test history so users " +
    "can review their progress; implementing a full user registration and authentication system; building a support-ticket " +
    "mechanism so users can ask security questions; and creating a secure admin panel for user management, test oversight, " +
    "and activity logging."
  ),
  heading2("1.5 Project Scope:"),
  body(
    "The project covers the development and deployment of a full-stack web platform that evaluates password strength and " +
    "promotes security awareness. The implemented scope includes:"
  ),
  bodyBullet("A public landing page (index.php) accessible to all visitors, presenting system features and educational content about password security standards."),
  bodyBullet("A user registration system (register.php) that allows new users to create accounts with a unique username, email address, and SHA-256-hashed password."),
  bodyBullet("A login and session management system (login.php, login_process.php) that authenticates users and routes them to role-specific dashboards."),
  bodyBullet("A password-strength testing page (user/test_password.php) where authenticated users enter a password and receive an immediate score, strength label, and improvement recommendations. Each test result is stored in the password_tests table."),
  bodyBullet("A personal test history page (user/my_tests.php) where users can review and delete their past password-test records."),
  bodyBullet("An account management page (user/account.php) where users can update their username, email, and password."),
  bodyBullet("A support ticket system (user/my_tickets.php, submit_question.php) where users can submit security questions categorised by topic, and view responses from the administrator."),
  bodyBullet("An administrator panel (admin/) with a dashboard (admin/dashboard.php), user management (admin/manage_users.php, admin/edit_user.php), password-test record management (admin/password_tests.php), activity log viewer (admin/view_logs.php), and ticket management with inline answer submission (admin/tickets.php)."),
  bodyBullet("A MySQL 8.0 database (mindyourpassword.sql) containing four tables: users, password_tests, log, and tickets."),
  bodyBullet("Docker and Docker Compose configuration files for containerised deployment using PHP 8.2-Apache and MySQL 8.0 images."),
  body(
    "The platform is designed to be educational and suitable for individuals, organisations, and students who wish to understand " +
    "how to build stronger password habits."
  ),
  heading2("1.6 Project Software and Hardware Requirements:"),
  heading3("Software Requirements:"),
  tableCaption("Table (1): Software requirements for Mind Your Password."),
  ...makeTable(
    ["Software", "Requirement"],
    [
      ["Operating System", "Windows 10/11 or any OS supporting Docker Desktop"],
      ["Web Browser", "Google Chrome, Microsoft Edge, Firefox, or Safari (any modern browser)"],
      ["Server Environment", "PHP 8.2 with Apache (via php:8.2-apache Docker image)"],
      ["Database", "MySQL 8.0 (via mysql:8.0 Docker image)"],
      ["Containerisation", "Docker Desktop, Docker Compose v2"],
      ["Backend Languages", "PHP 8.2, Python 3.x"],
      ["Frontend Technologies", "HTML5, CSS3, JavaScript (ES6+), Chart.js 4.4.1"],
      ["Development Tools", "VS Code or any text editor, Git"],
    ],
    null
  ),
  heading3("Hardware Requirements:"),
  tableCaption("Table (2): Hardware requirements for Mind Your Password."),
  ...makeTable(
    ["Hardware", "Requirement"],
    [
      ["Computer", "Any PC, laptop, or server capable of running Docker Desktop"],
      ["CPU", "Dual-core 1 GHz or higher (Intel Core i3 or equivalent recommended)"],
      ["Memory (RAM)", "8 GB minimum (4 GB usable for Docker containers)"],
      ["Hard Disk", "500 GB (at least 10 GB free for Docker images and database volumes)"],
      ["Network", "Internet connection required for accessing Google Fonts and Chart.js CDN"],
    ],
    null
  ),
  heading2("1.7 Project Limitations:"),
  body(
    "Although Mind Your Password provides useful password guidance, the current implementation has several known limitations. " +
    "The password-hashing algorithm used is SHA-256 via PHP's hash() function, which, while better than plain-text storage, " +
    "is not an adaptive hashing algorithm; a production system should use bcrypt or Argon2 for credential storage. " +
    "The system also stores the plain-text password in the Plain_Password column of the users table, which is a security " +
    "concern that should be removed in future versions. The strength-evaluation engine is rule-based and does not perform " +
    "breach-database lookups (e.g., Have I Been Pwned API) or entropy estimation beyond character-class scoring. " +
    "The administrator is identified purely by the hardcoded username 'admin' rather than a dedicated roles table. " +
    "The system does not implement two-factor authentication, account lockout policies, or HTTPS enforcement within the " +
    "application layer. These limitations represent areas for future improvement."
  ),
  heading2("1.8 Project Expected Output:"),
  body(
    "The delivered output is a fully functioning, containerised web platform where authenticated users test their passwords and " +
    "receive immediate, understandable feedback. The system displays a five-level strength rating (Very Weak, Weak, Medium, " +
    "Strong, Very Strong), highlights specific weaknesses, and provides targeted improvement suggestions aligned with ISO 27001 " +
    "and NIST SP 800-63 principles. Users can view their full test history and track improvement over time. A support ticket " +
    "system allows users to ask security questions and receive answers from the administrator. The admin panel provides complete " +
    "oversight of users, test records, activity logs, and tickets. The application is deployable in minutes using Docker Compose, " +
    "making it suitable for individuals, university labs, and small organisations seeking to raise password-security awareness."
  ),
  heading2("1.9 Project Schedule:"),
  body(
    "Project management encompasses planning, organising, securing, and managing resources to achieve specific goals. " +
    "The following table displays the project schedule:"
  ),
  tableCaption("Table (3): Project Schedule Management for Mind Your Password."),
  ...makeTable(
    ["Task", "Description", "Duration", "Dependency"],
    [
      ["T1", "Planning", "3 Days", "—"],
      ["T2", "Information Gathering", "2 Days", "T1"],
      ["T3", "Analysis", "4 Days", "T2"],
      ["T4", "Design & Implementation", "30 Days", "T3"],
      ["T5", "Testing & Refinement", "7 Days", "T4"],
      ["T6", "Documentation", "20 Days", "T5"],
      ["T7", "Submission", "1 Day", "T6"],
    ],
    null
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(1, "Gantt Chart for Mind Your Password"),
  figCaption("Figure (1): Gantt Chart for Mind Your Password."),
  heading2("1.10 Report Outline:"),
  body(
    "Chapter one presents a preamble in Section 1.1; the project motivation is elaborated in Section 1.2; the problem " +
    "statement is stated in Section 1.3; Section 1.4 lists the project aim and objectives; the project scope is identified " +
    "in Section 1.5; Section 1.6 provides the software and hardware requirements; Section 1.7 highlights the project " +
    "limitations; Section 1.8 addresses the project output; the project schedule is presented in Section 1.9; and this " +
    "report outline is in Section 1.10."
  ),
  body(
    "Chapter two presents an introduction in Section 2.1; existing systems are reviewed in Section 2.2; the overall " +
    "problems of existing systems are stated in Section 2.3; Section 2.4 presents the overall solution approach; and " +
    "the summary is in Section 2.5."
  ),
  body(
    "Chapter three presents an introduction in Section 3.1; the feasibility study is in Section 3.2; requirements " +
    "elicitation techniques are in Section 3.3; targeted users in Section 3.4; functional requirements definition in " +
    "Section 3.5; functional requirements specification in Section 3.6; non-functional requirements in Section 3.7; " +
    "and the chapter summary in Section 3.8."
  ),
  body(
    "Chapter four presents an introduction in Section 4.1; the Context Diagram in Section 4.2; the Data Flow Diagram " +
    "in Section 4.3; the Entity Relationship Diagram in Section 4.4; the UML Use Case Diagram in Section 4.5; UML " +
    "Sequence Diagrams in Section 4.6; the UML Class Diagram in Section 4.7; and the chapter summary in Section 4.8."
  ),
  pageBreak()
);

// ══════════════════════════════════════════════
// CHAPTER TWO: RELATED EXISTING SYSTEMS
// ══════════════════════════════════════════════
children.push(
  heading1("2.  Chapter Two: Related Existing Systems"),
  heading2("2.1 Introduction:"),
  body(
    "In today's digital world, people depend on online accounts for almost everything. Password security has therefore become a " +
    "major concern for individuals and organisations alike. Many users still create weak passwords or reuse the same password " +
    "across multiple websites, making them easy targets for credential-stuffing and brute-force attacks. Over the years, many " +
    "systems and tools have been created to help users measure password strength. These systems typically produce scores such " +
    "as 'weak,' 'medium,' or 'strong,' based on factors such as length, special characters, and common patterns. Although " +
    "helpful, they still carry important limitations. Some provide only basic scores without explaining the reasons behind " +
    "the weaknesses, and others do not follow standards such as NIST or ISO guidelines. This chapter reviews the most common " +
    "existing systems, identifies their shortcomings, and explains why a more educational and interactive system like " +
    "Mind Your Password is necessary."
  ),
  heading2("2.2 Existing Systems:"),
  body(
    "Several password-strength checkers are widely available. The most common are the inline meters embedded in sign-up forms " +
    "on popular websites. These meters typically evaluate the number of characters and the presence of uppercase letters, " +
    "lowercase letters, digits, and symbols, then render a coloured progress bar. Although simple to deploy, such meters " +
    "are not accurate because they do not detect predictable patterns, keyboard walks, or how easily the password can be " +
    "guessed through dictionary or brute-force attacks."
  ),
  body(
    "More sophisticated tools, such as the zxcvbn library developed by Dropbox, evaluate passwords against known patterns, " +
    "dictionary words, and common user habits. This approach is closer to real-world attack modelling because it attempts " +
    "to estimate crack time. However, zxcvbn does not provide deep educational feedback, does not present improvement " +
    "recommendations in plain language, and does not connect its results to official standards such as ISO 27001 or NIST SP 800-63."
  ),
  body(
    "Various websites also offer standalone password-testing tools. Many of these require the user to type the password " +
    "directly into a web form, which raises trust concerns: users may worry the site collects or logs their passwords. " +
    "Some of these tools do not follow modern security practices, do not explain the evaluation methodology, and focus " +
    "solely on scoring without offering awareness education or improvement advice."
  ),
  body(
    "Enterprise environments sometimes use internal password-policy enforcement tools. These tools are typically not " +
    "interactive: they enforce rules and reject non-compliant passwords without explaining to the user how to create a " +
    "better one. As a result, users become frustrated rather than informed, and the educational value is lost."
  ),
  heading2("2.3 Overall Problems of Existing Systems:"),
  body(
    "Although many password-checking tools exist, they share several common weaknesses. The most significant is that most " +
    "systems provide only simple scores without clear explanations. Users do not learn why their password is weak or how " +
    "an attacker could guess it. Another problem is that most tools do not align with official security standards, leaving " +
    "users without globally accepted guidance."
  ),
  body(
    "Most existing tools also ignore educational value. They do not provide awareness tips, examples of strong passwords, " +
    "or explanations of attack types such as dictionary attacks or brute-force attacks. Some tools are outdated and do not " +
    "check for repeated characters, keyboard sequences, or common combinations."
  ),
  body(
    "A further limitation is trust: some online password checkers may collect user data, making people reluctant to use " +
    "them. Additionally, most tools do not provide history dashboards, do not save test results for review, and do not " +
    "allow users to ask follow-up questions — all features that Mind Your Password has implemented."
  ),
  heading2("2.4 Overall Solution Approach:"),
  body(
    "The Mind Your Password system addresses all of these shortcomings by providing a more interactive, educational, and " +
    "trustworthy platform. Rather than giving only a basic score, the system explains exactly what makes a password weak, " +
    "where the specific risks lie, and how the user can strengthen it. The evaluation engine follows the principles of " +
    "ISO 27001 and NIST SP 800-63, giving users reliable, standards-aligned guidance."
  ),
  body(
    "To enhance the user experience, the system displays a clear five-level visual strength indicator, provides per-test " +
    "recommendations, and includes a built-in support ticket system through which users can pose security questions and " +
    "receive personalised answers from an administrator. The platform is built using HTML5, CSS3, and JavaScript for the " +
    "front end, PHP 8.2 for server-side logic, Python 3 as a secondary evaluation engine, MySQL 8.0 for data persistence, " +
    "and Docker for portable deployment. By storing all test results and activity logs, the system empowers users to track " +
    "their progress and build safer password habits over time."
  ),
  heading2("2.5 Summary:"),
  body(
    "The review of existing systems reveals that while many password-strength tools are available, they lack depth, " +
    "educational value, and proper standards alignment. Most tools focus only on scoring and do not explain weaknesses, " +
    "follow official guidelines, or teach users how to improve. Mind Your Password fills this gap by offering a secure, " +
    "user-friendly, and educational platform that not only evaluates passwords but also stores test history, provides " +
    "standards-based guidance, and maintains an interactive support channel between users and the system administrator."
  ),
  pageBreak()
);

// ══════════════════════════════════════════════
// CHAPTER THREE: SYSTEM REQUIREMENTS
// ══════════════════════════════════════════════
children.push(
  heading1("3.  Chapter Three: System Requirements Engineering and Analysis"),
  heading2("3.1 Introduction:"),
  body(
    "This chapter provides a detailed description of the system requirements and analysis for Mind Your Password, including " +
    "a full description of the system's functionality, the definition and specification for each requirement, and the " +
    "non-functional requirements that govern quality attributes such as security, performance, and usability."
  ),
  heading2("3.2 Feasibility Study:"),
  heading3("Technical Feasibility:"),
  bodyBullet(
    "The system is implemented as a web-based application hosted within Docker containers, accessible from any device " +
    "with a modern web browser. No additional software installation is required on the client side."
  ),
  bodyBullet("Front-end technologies: HTML5, CSS3 (custom stylesheets per page), JavaScript (ES6), Chart.js 4.4.1."),
  bodyBullet(
    "Back-end technologies: PHP 8.2 (server-side logic and password evaluation via includes/password_checker.php), " +
    "Python 3 (secondary evaluation engine at python/check_password.py)."
  ),
  bodyBullet("Database: MySQL 8.0 with four tables: users, password_tests, log, and tickets."),
  bodyBullet(
    "Server: Apache (php:8.2-apache Docker image, port 8080). The database runs as a separate Docker service (mysql:8.0) " +
    "on an internal Docker network, with a health-check before the application container starts."
  ),
  bodyBullet(
    "Containerisation: Docker Compose v2, which defines two services (app and db) and a named volume (db_data) for " +
    "persistent MySQL data. The mindyourpassword.sql file is mounted as an initialisation script."
  ),
  heading3("Operational Feasibility:"),
  bodyBullet(
    "The web interface follows familiar form-based interaction patterns (login, registration, testing, account management). " +
    "No user training is required; all pages include contextual labels and inline feedback messages."
  ),
  bodyBullet(
    "The administrator accesses the system by logging in with the reserved username 'admin'. The system automatically " +
    "routes admin-level users to the admin dashboard (admin/dashboard.php) and applies middleware protection " +
    "(protect_admin_page() in includes/functions.php) to all admin routes."
  ),
  bodyBullet(
    "Session management is handled entirely server-side via PHP sessions. The is_logged_in(), is_admin(), protect_page(), " +
    "and protect_admin_page() functions in includes/functions.php enforce access control on every protected page."
  ),
  heading3("Economic Feasibility:"),
  heading3("Development Cost:"),
  heading3("Personal Costs:"),
  tableCaption("Table (4): Personal Costs."),
  ...makeTable(
    ["Employee", "Cost per Hour", "Hours", "Total Cost"],
    [
      ["1 System Analyst", "30 JOD", "20 hr", "600 JOD"],
      ["1 System Administrator", "15 JOD", "30 hr", "450 JOD"],
      ["2 Programmers", "20 JOD", "130 hr", "2,600 JOD"],
      ["1 GUI Designer", "10 JOD", "20 hr", "200 JOD"],
      ["1 Database Specialist", "10 JOD", "15 hr", "150 JOD"],
      ["Total", "", "", "4,000 JOD"],
    ],
    null
  ),
  heading3("New Hardware and Software:"),
  tableCaption("Table (5): New Hardware and Software."),
  ...makeTable(
    ["Hardware & Software", "Cost"],
    [
      ["1 Computer", "550 JOD"],
      ["1 DBMS Software (MySQL 8.0)", "350 JOD"],
      ["1 Development Server", "500 JOD"],
      ["Total", "1,400 JOD"],
    ],
    null
  ),
  new Paragraph({
    children: [new TextRun({ text: "Development Cost = 4,000 + 1,400 = 5,400 JOD (For Development Year).", font: FONT, size: FONT_SIZE, bold: true })],
    spacing: { before: 200, after: 200 },
    indent: { left: convertInchesToTwip(0.5) }
  }),
  heading3("Operating Cost:"),
  bodyBullet("Employees:"),
  bodySubBullet("2 Programmers (130 hr each × 20 JOD/hr) = 2,600 JOD."),
  bodySubBullet("1 System Administrator (1,000 hr × 5 JOD/hr) = 5,000 JOD."),
  bodySubBullet("Total = 7,600 JOD."),
  bodyBullet("Expenses:"),
  bodySubBullet("1 Maintenance agreement for server = 350 JOD."),
  bodySubBullet("1 Maintenance agreement for DBMS Software = 200 JOD."),
  bodySubBullet("Total = 550 JOD."),
  new Paragraph({
    children: [new TextRun({ text: "Operating Cost = 7,600 + 550 = 8,150 JOD (For First Operating Year).", font: FONT, size: FONT_SIZE, bold: true })],
    spacing: { before: 200, after: 200 },
    indent: { left: convertInchesToTwip(0.5) }
  }),
  heading3("Benefits:"),
  bodyBullet("Tangible Benefits: Benefits measurable in monetary terms."),
  tableCaption("Table (6): Tangible Benefits."),
  ...makeTable(
    ["Tangible Benefits Worksheet: Year 1–5", "Amount"],
    [
      ["1. Cost reduction / avoidance of communication gaps", "1,650 JOD"],
      ["2. Error reduction in password-related incidents", "2,800 JOD"],
      ["3. Increased organisational flexibility", "2,750 JOD"],
      ["4. Increased speed of security-awareness activities", "2,400 JOD"],
      ["5. Improvement in management planning and control", "2,100 JOD"],
      ["Total Tangible Benefits", "11,700 JOD"],
    ],
    null
  ),
  bodyBullet("Intangible Benefits: Benefits that cannot be directly measured in monetary terms, including improved user awareness, reduced risk of account compromise, and higher confidence in digital security practices."),
  heading3("Payback Analysis:"),
  tableCaption("Table (7): Payback Analysis."),
  ...makeTable(
    ["Cash Flow", "Year 0", "Year 1", "Year 2", "Year 3", "Year 4", "Year 5"],
    [
      ["Development Cost", "(5,400)", "0", "0", "0", "0", "0"],
      ["Operating Cost", "0", "(8,150)", "(9,150)", "(10,150)", "(11,150)", "(12,150)"],
      ["Benefits", "0", "11,700", "12,700", "13,700", "14,700", "15,700"],
      ["Discount Rate (10%)", "1", "0.9091", "0.8264", "0.7513", "0.6830", "0.6209"],
      ["Time Adjusted Cost", "(5,400)", "(7,409)", "(7,563)", "(7,626)", "(7,615)", "(7,547)"],
      ["Time Adjusted Benefits", "0", "10,637", "10,495", "10,293", "10,040", "9,748"],
      ["Cumulative Adj. Cost", "(5,400)", "(12,809)", "(20,372)", "(27,998)", "(35,613)", "(43,160)"],
      ["Cumulative Adj. Benefits", "0", "10,637", "21,132", "31,425", "41,465", "51,213"],
      ["Net (Cost & Benefits)", "(5,400)", "(2,172)", "760", "3,427", "5,852", "8,053"],
    ],
    null
  ),
  bodyBullet("Payback Year = The Second Year (Year 2)."),
  bodyBullet("Lifetime ROI = (51,213 − 43,160) / 43,160 ≈ 18.7%."),
  bodyBullet("Net Present Value (NPV) = 51,213 − 43,160 = 8,053 JOD."),
  heading2("3.3 Requirements Elicitation Techniques:"),
  body(
    "Good requirements start with good sources. After identifying those sources, several techniques were used to gather requirements."
  ),
  heading3("Send Questionnaires:"),
  body(
    "Questionnaires were distributed to potential users — students and staff familiar with online accounts — to identify " +
    "common password habits, frustrations with existing tools, and desired features. This technique provided statistical " +
    "insight into user behaviour without requiring face-to-face meetings with every stakeholder."
  ),
  heading3("Software Development Life Cycle (SDLC):"),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(2, "Software Development Life Cycle (SDLC) — Waterfall Model"),
  figCaption("Figure (2): Software Development Life Cycle (SDLC)."),
  bodyBullet("Project Initiation and Planning: Defined project feasibility, identified scope and stakeholders, and allocated team responsibilities."),
  bodyBullet("Project Analysis: Gathered and structured system requirements, identifying all user and administrator interactions."),
  bodyBullet("Project Design: Designed the database schema (ERD), PHP class structure, and HTML/CSS page layouts, then documented these in UML diagrams."),
  bodyBullet("Implementation: Coded all PHP pages, wrote the password-evaluation engines in PHP and Python, created all HTML templates and CSS stylesheets, and set up Docker containerisation."),
  bodyBullet("Testing: Tested the application with real user data to verify all functional requirements, including login/logout flows, password evaluation accuracy, ticket submission, and admin operations."),
  bodyBullet("Maintenance: Identified residual issues (such as the plain-text password storage) for remediation in future releases."),
  heading2("3.4 Targeted Users:"),
  body(
    "Mind Your Password is designed for two main categories of users."
  ),
  body(
    "The first category comprises regular users — students, professionals, or any individual who wants to evaluate and " +
    "improve their passwords. These users register an account, log in, test passwords, view their test history, manage " +
    "their account, and submit support tickets to ask security-related questions."
  ),
  body(
    "The second category is the system administrator, who logs in using the reserved username 'admin'. The administrator " +
    "manages the user list (add, edit, delete), views all password-test records, monitors the activity log, and handles " +
    "support tickets by providing answers and closing resolved queries."
  ),
  heading2("3.5 Functional Requirements Definition:"),
  heading3("Administrator Section:"),
  numberedItem("3.5.1", "Login: The administrator accesses the system via the shared login page (login.php) using the username 'admin' and the corresponding SHA-256-hashed password. On success, the system redirects to admin/dashboard.php."),
  numberedItem("3.5.2", "Logout: The administrator clicks the logout button in the navigation bar, which invokes admin/logout.php. This function logs the 'Logout' action to the log table, destroys the PHP session, and redirects to index.php."),
  numberedItem("3.5.3", "Users Management: Via admin/manage_users.php, the administrator can add new users (POST form), edit existing users (via admin/edit_user.php), delete users (GET parameter ?delete=ID), and list all non-admin users ordered by creation date. All changes are reflected in the users table."),
  numberedItem("3.5.4", "Password Tests Management: Via admin/password_tests.php, the administrator can view all password-test records joined with the users table (showing username, password entered, strength level, feedback, and date/time), and delete any record using ?delete=ID."),
  numberedItem("3.5.5", "View Activity Logs: Via admin/view_logs.php, the administrator reviews all login and logout events recorded in the log table, joined with usernames. Individual log entries can also be deleted."),
  numberedItem("3.5.6", "Tickets Management: Via admin/tickets.php, the administrator views all submitted support tickets, submits answers (which sets Status to 'closed' and clears the read_by_user flag so users are notified), toggles ticket status between open and closed, and deletes tickets."),
  heading3("Users Section:"),
  numberedItem("3.5.7", "Register: Via register.php, a new visitor provides a username, email, and password. The system validates that the username is unique, hashes the password with SHA-256, and inserts a new record into the users table."),
  numberedItem("3.5.8", "Login: Via login.php and login_process.php, an existing user submits their credentials. The system queries the users table for a matching username and SHA-256-hashed password, starts a PHP session, logs the 'Login' action, and redirects to user/dashboard.php."),
  numberedItem("3.5.9", "Logout: Via user/logout.php, the user ends the session. The 'Logout' action is written to the log table, the session is destroyed, and the user is redirected to index.php."),
  numberedItem("3.5.10", "Manage Account: Via user/account.php, the user can update their username, email, and optionally change their password (requiring the current password for verification). Changes are saved to the users table and the updated username is reflected immediately in the session."),
  numberedItem("3.5.11", "Password Strength Testing: Via user/test_password.php, the user submits a password. The PHP engine (check_password() in includes/password_checker.php) evaluates the password and returns a score, a strength label (Very Weak / Weak / Medium / Strong / Very Strong), and a list of feedback messages. The result is stored in the password_tests table (columns: User_ID, Password_Entered, Strength_Level, Feedback, Test_Date_Time). A 'Tested a password' action is also logged."),
  numberedItem("3.5.12", "View Test History: Via user/my_tests.php, the user reviews all their past password-test records ordered by date (newest first). Individual records can be deleted."),
  numberedItem("3.5.13", "Submit Support Ticket: Via user/my_tickets.php and submit_question.php, the user submits a question by providing a name, email, category (e.g., Password Security, Phishing, Online Safety, Hacking, Other), and question text. The record is inserted into the tickets table with Status = 'open'. When the administrator answers, the ticket is closed and the user is notified via a badge in the navigation bar."),
  heading2("3.6 Functional Requirements Specification:"),
  heading3("Administration Section:"),
  numberedItem("3.6.1", "Login: The admin submits username and password via the login form. login_process.php queries the users table using a prepared statement, hashes the submitted password with SHA-256, and compares it. On success, $_SESSION['user_id'] and $_SESSION['username'] are set, a 'Login' record is inserted into the log table, and the admin is redirected to admin/dashboard.php. On failure, the page redirects to login.php?error=1."),
  numberedItem("3.6.2", "Logout: admin/logout.php calls log_action() to write a 'Logout' entry to the log table, calls session_destroy(), and redirects to ../index.php."),
  numberedItem("3.6.3", "Users Management: admin/manage_users.php is protected by protect_admin_page(). On GET with ?delete=ID, the query deletes the user if Username != 'admin'. On POST with add_user, the username uniqueness check runs before insertion. admin/edit_user.php fetches the target user by ID and updates the username, email, and (optionally) the SHA-256-hashed password."),
  numberedItem("3.6.4", "Password Tests Management: admin/password_tests.php joins the password_tests and users tables and displays all records in reverse chronological order. A delete link executes DELETE FROM password_tests WHERE ID = ? and logs the action."),
  numberedItem("3.6.5", "View Activity Logs: admin/view_logs.php joins the log and users tables to display a full audit trail. Records can be deleted individually."),
  numberedItem("3.6.6", "Tickets Management: admin/tickets.php supports three operations via GET: ?toggle=ID switches status between open and closed; ?delete=ID removes the ticket. POST with answer_id submits an answer, updates Status = 'closed', and sets read_by_user = 0 so users see a notification badge."),
  heading3("Users Section:"),
  numberedItem("3.6.7", "Register: register.php checks username uniqueness with a direct query, calls hash_password() (SHA-256), and inserts the user record. On success it redirects to index.php?registered=1."),
  numberedItem("3.6.8", "Login: login_process.php hashes the submitted password and runs a prepared SELECT statement. If one row is returned, the session is created and the log table is updated."),
  numberedItem("3.6.9", "Logout: user/logout.php calls log_action() then session_destroy()."),
  numberedItem("3.6.10", "Manage Account: user/account.php verifies the current password before applying a new one. All updates are executed via direct UPDATE queries on the users table. The session username is refreshed immediately."),
  numberedItem("3.6.11", "Password Strength Testing: user/test_password.php calls check_password($password) from includes/password_checker.php. The function calculates a score (0–8+) based on length tiers, character class presence, common-password list, repeated characters, and sequential patterns, then maps the score to a strength label. The result is inserted into password_tests and logged."),
  numberedItem("3.6.12", "View Test History: user/my_tests.php queries all password_tests rows for the current user ordered by Test_Date_Time DESC. The ?delete=ID parameter enforces user ownership (WHERE ID = ? AND User_ID = ?) before deleting."),
  numberedItem("3.6.13", "Submit Support Ticket: submit_question.php validates all required POST fields and inserts a new row into the tickets table. user/my_tickets.php marks all answered tickets as read_by_user = 1 on page load, clearing the notification badge."),
  heading2("3.7 Non-Functional Requirements:"),
  tableCaption("Table (8): Non-Functional Requirements."),
  ...makeTable(
    ["Requirement #", "Title", "Description"],
    [
      ["NFR1", "Security", "User credentials are stored as SHA-256 hashes in the users table. All admin and user pages are protected by session checks (protect_page() / protect_admin_page()). Prepared statements are used in login_process.php and ticket operations to prevent SQL injection."],
      ["NFR2", "Performance", "Password evaluation is executed entirely server-side by the PHP engine in includes/password_checker.php, returning a result on the same HTTP response. No round-trips to external APIs are needed, keeping latency under 100 ms on a local server."],
      ["NFR3", "Reliability", "The Docker Compose health-check configuration ensures the database is fully operational before the PHP application container starts. The database volume (db_data) persists data across container restarts."],
      ["NFR4", "Usability", "Each page uses a dedicated CSS stylesheet (assets/css/) and provides inline error messages and success notifications. Users receive immediate visual feedback (strength label and colour) upon testing a password."],
      ["NFR5", "Availability", "The application is deployed via Docker Compose with restart: on-failure, ensuring automatic container recovery after unexpected shutdowns."],
      ["NFR6", "Scalability", "The MySQL schema uses InnoDB with foreign-key constraints and CASCADE deletes. The containerised architecture allows horizontal scaling by adding additional PHP-Apache instances behind a load balancer without changes to the database layer."],
    ],
    null
  ),
  heading2("3.8 Summary:"),
  body(
    "This chapter defined the SDLC model followed during the development of Mind Your Password and documented the complete " +
    "set of system requirements. The feasibility study confirmed that the project is technically, operationally, and " +
    "economically viable. Thirteen functional requirements were identified and specified for both the administrator and " +
    "user roles, covering authentication, password testing, account management, support tickets, and administrative " +
    "oversight. Six non-functional requirements were also defined, covering security, performance, reliability, usability, " +
    "availability, and scalability."
  ),
  pageBreak()
);

// ══════════════════════════════════════════════
// CHAPTER FOUR: SYSTEM DESIGN
// ══════════════════════════════════════════════
children.push(
  heading1("4.  Chapter Four: System Design"),
  heading2("4.1 Introduction:"),
  body(
    "This chapter presents the key design artefacts for Mind Your Password. It includes a context diagram that shows the " +
    "system's external actors and data flows, a data flow diagram (DFD) detailing internal processes, an entity relationship " +
    "diagram (ERD) representing the four-table database schema, a UML use case diagram capturing actor interactions, " +
    "UML sequence diagrams for the primary workflows (admin login/logout and user login/logout), and a UML class diagram " +
    "reflecting the implemented database entities."
  ),
  heading2("4.2 Context Diagram:"),
  body(
    "The context diagram (Figure 3) shows Mind Your Password as the central process (Level 0) interacting with two " +
    "external entities: Administration and Users. The Administration actor sends user management information and login " +
    "requests to the system and receives a login reply and a list of users. The Users actor sends login requests and " +
    "password test information to the system and receives login replies and password test results."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(3, "Context Level Diagram — Mind Your Password interacting with Administration and Users"),
  figCaption("Figure (3): Context Level Diagram."),
  heading2("4.3 Data Flow Diagram (DFD):"),
  body(
    "The Level-1 DFD (Figure 4) expands the central process into its constituent sub-processes. Process 1.0 (Login) " +
    "authenticates both users and administrators against data store D1 (system/users) and routes them to either the " +
    "Admin or User sub-system. Process 2.0 (Manage Users) handles CRUD operations on data store D2 (users table), " +
    "driven by the Admin actor. Process 6.0 (Manage Password Tests) processes test submissions from users, writes " +
    "results to data store D3 (password_tests table), and returns strength results. A separate log data store records " +
    "all login, logout, and test events for the administrator's review."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(4, "Level-1 Data Flow Diagram — showing Login (1.0), Manage Users (2.0), and Manage Password Tests (6.0) processes with D1/D2/D3 data stores"),
  figCaption("Figure (4): Data Flow Diagram (DFD)."),
  heading2("4.4 Entity Relationship Diagram (ERD):"),
  body(
    "The database comprises four tables as defined in mindyourpassword.sql. Figure 5 illustrates the entity relationships:"
  ),
  bodyBullet("users (ID PK, Username UNIQUE, Email, Password VARCHAR(64), Plain_Password, Created_At) — stores all registered accounts."),
  bodyBullet("password_tests (ID PK, User_ID FK→users.ID ON DELETE CASCADE, Password_Entered, Strength_Level, Feedback TEXT, Test_Date_Time) — records every password evaluation submitted by a user. One user has many password tests (1:M)."),
  bodyBullet("log (ID PK, User_ID FK→users.ID ON DELETE CASCADE, Action VARCHAR(255), Date_Time) — records login and logout events. One user has many log entries (1:M)."),
  bodyBullet("tickets (ID PK, Name, Email, Category, Question TEXT, Answer TEXT, Status ENUM('open','closed'), user_id FK→users.ID, read_by_user TINYINT(1), Submitted_At) — stores support questions and administrator answers."),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(5, "ERD — four entities: users (1) → password_tests (M), users (1) → log (M), users (1) → tickets (M), with all attributes shown"),
  figCaption("Figure (5): Entity Relationship Diagram (ERD)."),
  heading2("4.5 UML Use Case Diagram:"),
  body(
    "Figure 6 presents the UML use case diagram for Mind Your Password. The system boundary contains all use cases. " +
    "The Users actor (representing both regular users and the admin) interacts with the Login use case. From Login, " +
    "the following use cases are included via <<include>> relationships: Manage Users (admin only), Manage Password Tests " +
    "(admin only), View Activity Logs (admin only), Manage Tickets (admin only), Test Password (users), View Test History " +
    "(users), Submit Ticket (users), and Manage Account (users)."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(6, "UML Use Case Diagram — Admin use cases: Manage Users, Manage Password Tests, View Logs, Manage Tickets; User use cases: Test Password, View History, Submit Ticket, Manage Account; all <<include>> Login"),
  figCaption("Figure (6): Use Case Diagram."),
  heading2("4.6 UML Sequence Diagram:"),
  heading3("Administrator Section:"),
  heading3("Login:"),
  body(
    "Figure 7 shows the admin login sequence. The Admin actor enters credentials on the login page and clicks Submit. " +
    "login_process.php sends a parameterised query to the Database (users table). If the result returns one row (credentials " +
    "verified = True), the session is created, a 'Login' entry is written to the log table, and the admin is redirected to " +
    "admin/dashboard.php. If verification fails (False), the admin is redirected to login.php?error=1 with an error message."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(7, "Admin Login Sequence Diagram — Admin → Login Page → (verify) → Database → Admin Dashboard (success) or error message (failure)"),
  figCaption("Figure (7): Admin Login Sequence Diagram."),
  heading3("Logout:"),
  body(
    "Figure 8 shows the admin logout sequence. After being authenticated, the Admin clicks the logout button. " +
    "admin/logout.php calls log_action() to insert a 'Logout' record into the log table, then calls session_destroy() " +
    "to close the session. The system redirects the admin to index.php (the landing page)."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(8, "Admin Logout Sequence Diagram — Admin → Admin Home Page → Send Logout Request → Database (close session) → Landing Page"),
  figCaption("Figure (8): Admin Logout Sequence Diagram."),
  heading3("Users Section:"),
  heading3("Login:"),
  body(
    "Figure 9 illustrates the user login sequence. The User enters a valid username and password on login.php and " +
    "clicks Submit. login_process.php sends a prepared SELECT query to the Database. If one row is returned " +
    "(Users Verified = True), the session is initialised with user_id and username, a 'Login' action is logged, " +
    "and the user is redirected to user/dashboard.php. If verification fails (Users Verified = False), an error " +
    "message is displayed and the user remains on the login page."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(9, "User Login Sequence Diagram — User → Users Login Page → (verify) → Database → User Dashboard (success) or error (failure)"),
  figCaption("Figure (9): User Login Sequence Diagram."),
  heading3("Logout:"),
  body(
    "Figure 10 shows the user logout sequence. After authentication, the User clicks the logout button. " +
    "user/logout.php calls log_action() to insert a 'Logout' record into the log table, then destroys the session " +
    "and redirects to index.php."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(10, "User Logout Sequence Diagram — User → Users Home Page → Send Logout Request → Database (close session) → Landing Page"),
  figCaption("Figure (10): User Logout Sequence Diagram."),
  heading2("4.7 UML Class Diagram:"),
  body(
    "Figure 11 presents the UML class diagram reflecting the four entities implemented in the database. " +
    "The users class has attributes ID (PK), Username, Email, Password, Plain_Password, and Created_At. " +
    "The password_tests class has attributes ID (PK), User_ID (FK), Password_Entered, Strength_Level, Feedback, " +
    "and Test_Date_Time, with a many-to-one association to users (many tests belong to one user). " +
    "The log class has attributes ID (PK), User_ID (FK), Action, and Date_Time, with a many-to-one association to users. " +
    "The tickets class has attributes ID (PK), Name, Email, Category, Question, Answer, Status, user_id (FK), " +
    "read_by_user, and Submitted_At, also with a many-to-one association to users."
  ),
  new Paragraph({ spacing: { before: 200, after: 120 } }),
  figPlaceholder(11, "UML Class Diagram — users (1) ← password_tests (*), users (1) ← log (*), users (1) ← tickets (*), showing all attributes for each class"),
  figCaption("Figure (11): UML Class Diagram."),
  heading2("4.8 Summary:"),
  body(
    "This chapter defined the system design for Mind Your Password through six key artefacts. The context diagram " +
    "showed the system boundary and its two external actors. The Level-1 DFD detailed the Login, Manage Users, and " +
    "Manage Password Tests processes and their associated data stores. The ERD documented the four-table MySQL schema " +
    "(users, password_tests, log, tickets) and their foreign-key relationships. The use case diagram captured all " +
    "thirteen functional interactions for both admin and user roles. The sequence diagrams illustrated the precise " +
    "message flows for the four primary authentication scenarios. Finally, the class diagram reflected the implemented " +
    "data model, confirming the one-to-many relationships between users and each of the three dependent tables."
  )
);

// ─── Assemble and write ────────────────────────────────────────────────────
const doc = new Document({
  styles: {
    default: {
      document: {
        run: { font: FONT, size: FONT_SIZE },
        paragraph: { spacing: { line: 480, lineRule: "auto" } }
      }
    },
    paragraphStyles: [
      {
        id: "Heading1",
        name: "Heading 1",
        basedOn: "Normal",
        next: "Normal",
        run: { bold: true, size: 28, font: FONT, color: "000000" },
        paragraph: { spacing: { before: 360, after: 200 } }
      },
      {
        id: "Heading2",
        name: "Heading 2",
        basedOn: "Normal",
        next: "Normal",
        run: { bold: true, size: FONT_SIZE, font: FONT, color: "000000" },
        paragraph: { spacing: { before: 280, after: 160 } }
      },
      {
        id: "Heading3",
        name: "Heading 3",
        basedOn: "Normal",
        next: "Normal",
        run: { bold: true, size: FONT_SIZE, font: FONT, color: "000000" },
        paragraph: { spacing: { before: 200, after: 120 } }
      }
    ]
  },
  sections: [{
    properties: {
      page: {
        margin: {
          top: convertInchesToTwip(1.0),
          bottom: convertInchesToTwip(1.0),
          left: convertInchesToTwip(1.25),
          right: convertInchesToTwip(1.25)
        }
      }
    },
    children
  }]
});

Packer.toBuffer(doc).then(buffer => {
  fs.writeFileSync("Documentation_Updated.docx", buffer);
  console.log("Documentation_Updated.docx generated successfully.");
});
