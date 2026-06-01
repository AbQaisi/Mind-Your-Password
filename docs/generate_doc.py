from docx import Document
from docx.shared import Pt, RGBColor, Inches
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

doc = Document()

# ── Styles ────────────────────────────────────────────────────────────────────
DARK   = RGBColor(0x1a, 0x1a, 0x2e)
ACCENT = RGBColor(0x00, 0xc8, 0xff)
GREEN  = RGBColor(0x00, 0xc8, 0x64)
AMBER  = RGBColor(0xf0, 0xa5, 0x00)
RED    = RGBColor(0xe5, 0x39, 0x35)
BODY   = RGBColor(0x22, 0x22, 0x22)

def set_font(run, bold=False, italic=False, size=11, color=BODY):
    run.bold   = bold
    run.italic = italic
    run.font.size  = Pt(size)
    run.font.color.rgb = color
    run.font.name      = 'Calibri'

def heading1(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(18)
    p.paragraph_format.space_after  = Pt(6)
    run = p.add_run(text)
    set_font(run, bold=True, size=20, color=DARK)
    # bottom border
    pPr = p._p.get_or_add_pPr()
    pBdr = OxmlElement('w:pBdr')
    bottom = OxmlElement('w:bottom')
    bottom.set(qn('w:val'), 'single')
    bottom.set(qn('w:sz'), '6')
    bottom.set(qn('w:space'), '4')
    bottom.set(qn('w:color'), '001a2e')
    pBdr.append(bottom)
    pPr.append(pBdr)

def heading2(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(14)
    p.paragraph_format.space_after  = Pt(4)
    run = p.add_run(text)
    set_font(run, bold=True, size=14, color=DARK)

def heading3(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(10)
    p.paragraph_format.space_after  = Pt(2)
    run = p.add_run(text)
    set_font(run, bold=True, size=12, color=RGBColor(0x00, 0x60, 0x80))

def body(text):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(6)
    run = p.add_run(text)
    set_font(run, size=11)

def body_mixed(parts):
    """parts = list of (text, bold, color)"""
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(6)
    for text, bold, color in parts:
        run = p.add_run(text)
        set_font(run, bold=bold, size=11, color=color or BODY)

def bullet(text, level=0):
    p = doc.add_paragraph(style='List Bullet')
    p.paragraph_format.left_indent   = Inches(0.25 + level * 0.25)
    p.paragraph_format.space_after   = Pt(3)
    run = p.add_run(text)
    set_font(run, size=11)

def bullet_mixed(parts, level=0):
    p = doc.add_paragraph(style='List Bullet')
    p.paragraph_format.left_indent = Inches(0.25 + level * 0.25)
    p.paragraph_format.space_after = Pt(3)
    for text, bold, color in parts:
        run = p.add_run(text)
        set_font(run, bold=bold, size=11, color=color or BODY)

def note(text, color=AMBER):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after  = Pt(8)
    p.paragraph_format.left_indent  = Inches(0.2)
    run = p.add_run(text)
    set_font(run, italic=True, size=10.5, color=color)

def code(text):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent  = Inches(0.3)
    p.paragraph_format.space_after  = Pt(6)
    run = p.add_run(text)
    run.font.name = 'Courier New'
    run.font.size = Pt(9.5)
    run.font.color.rgb = RGBColor(0x00, 0x60, 0x80)

def add_table(headers, rows):
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = 'Table Grid'
    hdr = table.rows[0].cells
    for i, h in enumerate(headers):
        hdr[i].text = h
        for run in hdr[i].paragraphs[0].runs:
            run.bold = True
            run.font.size = Pt(10)
            run.font.color.rgb = RGBColor(0xff, 0xff, 0xff)
        shading = OxmlElement('w:shd')
        shading.set(qn('w:val'),   'clear')
        shading.set(qn('w:color'), 'auto')
        shading.set(qn('w:fill'),  '1a1a2e')
        hdr[i].paragraphs[0]._p.get_or_add_pPr().append(shading)
    for r, row_data in enumerate(rows):
        row_cells = table.rows[r + 1].cells
        for c, val in enumerate(row_data):
            row_cells[c].text = val
            for run in row_cells[c].paragraphs[0].runs:
                run.font.size = Pt(10)
        if r % 2 == 0:
            for cell in row_cells:
                shading = OxmlElement('w:shd')
                shading.set(qn('w:val'),   'clear')
                shading.set(qn('w:color'), 'auto')
                shading.set(qn('w:fill'),  'f5f8fc')
                cell.paragraphs[0]._p.get_or_add_pPr().append(shading)
    doc.add_paragraph()

def page_break():
    doc.add_page_break()

# ═══════════════════════════════════════════════════════════════════════════════
# COVER
# ═══════════════════════════════════════════════════════════════════════════════
p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(60)
run = p.add_run('Mind Your Password')
set_font(run, bold=True, size=28, color=DARK)

p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = p.add_run('Feature Documentation')
set_font(run, size=16, color=RGBColor(0x44, 0x44, 0x66))

p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
p.paragraph_format.space_before = Pt(8)
run = p.add_run('Encrypted Messaging  •  Hash Visualizer  •  Reverse Hash Lookup')
set_font(run, italic=True, size=12, color=RGBColor(0x88, 0x88, 0xaa))

doc.add_paragraph()
p = doc.add_paragraph()
p.alignment = WD_ALIGN_PARAGRAPH.CENTER
run = p.add_run('Version 1.0  |  2025')
set_font(run, size=10, color=RGBColor(0xaa, 0xaa, 0xaa))

page_break()

# ═══════════════════════════════════════════════════════════════════════════════
# SECTION 1 — ENCRYPTED MESSAGING
# ═══════════════════════════════════════════════════════════════════════════════
heading1('1. Encrypted Messaging')

body('The Messaging feature allows registered users to exchange end-to-end encrypted messages using a symmetric shared key. No plaintext is ever stored on the server — all encryption and decryption happens inside the user\'s browser.')

heading2('1.1  How It Works')

body('The system uses a two-layer protection model:')

bullet_mixed([('Layer 1 — Page lock: ', True, DARK), ('The user must enter their account password to open the Messages page. This is verified server-side before any conversation data is shown.', False, None)])
bullet_mixed([('Layer 2 — Conversation key: ', True, DARK), ('Each conversation is protected by a separate shared passphrase that both participants must agree on and share privately (never through the app).', False, None)])

heading2('1.2  Cryptographic Design')

heading3('Key Derivation')
body('When a user enters the conversation passphrase, the browser derives a 256-bit AES-GCM key using PBKDF2:')
code('Algorithm : PBKDF2-SHA-256')
code('Iterations: 150,000')
code('Salt      : 16 random bytes, generated once per conversation, stored on the server')
code('Output    : AES-256-GCM key (never leaves the browser)')

heading3('Encryption')
body('Every message is encrypted individually before being sent to the server:')
code('Algorithm : AES-256-GCM')
code('IV        : 12 random bytes, generated fresh for every message')
code('Stored    : ciphertext (Base64) + IV (Base64) — no plaintext, ever')

heading3('Key Verification')
body('To confirm both users are using the same key without revealing it, the app encrypts a known string ("MYP_CONVO_VERIFY_v1") with the derived key and stores the result on the server as a verifier. When either user enters a key, the app attempts to decrypt the verifier — a successful decryption confirms the correct key without any server-side knowledge of it.')

heading2('1.3  Database Schema')

add_table(
    ['Table', 'Column', 'Type', 'Purpose'],
    [
        ('messages', 'id',                'INT PK',       'Unique message identifier'),
        ('messages', 'sender_id',         'INT FK',       'References users(ID)'),
        ('messages', 'recipient_id',      'INT FK',       'References users(ID)'),
        ('messages', 'encrypted_content', 'MEDIUMTEXT',   'AES-GCM ciphertext (Base64)'),
        ('messages', 'content_iv',        'VARCHAR(128)', 'AES-GCM IV (Base64)'),
        ('messages', 'sent_at',           'DATETIME',     'Timestamp'),
        ('messages', 'is_read',           'TINYINT',      '0 = unread, 1 = read'),
        ('conversation_keys', 'convo_key',    'VARCHAR(64) PK', 'e.g. "3-7" (lower_id-higher_id)'),
        ('conversation_keys', 'salt',         'VARCHAR(128)',   'PBKDF2 salt (Base64)'),
        ('conversation_keys', 'verifier',     'MEDIUMTEXT',     'Encrypted known string for key verification'),
        ('conversation_keys', 'verifier_iv',  'VARCHAR(128)',   'IV for the verifier ciphertext'),
    ]
)

heading2('1.4  API Endpoints  (messages_ajax.php)')

add_table(
    ['Action', 'Method', 'Description'],
    [
        ('verify_password',   'POST', 'Verifies the user\'s account password (SHA-256) to unlock the Messages page'),
        ('get_convo_info',    'GET',  'Returns the conversation salt and verifier; creates the salt if this is a new conversation'),
        ('set_convo_verifier','POST', 'Stores the encrypted verifier the first time a key is established (first-writer-wins)'),
        ('get_users',         'GET',  'Returns all non-admin users the current user can message'),
        ('get_conversations', 'GET',  'Returns conversations the user is part of, ordered by most recent message'),
        ('get_messages',      'GET',  'Returns all messages in a conversation and marks them as read'),
        ('send_message',      'POST', 'Inserts a new encrypted message into the database'),
        ('rekey_messages',    'POST', 'Re-encrypts all messages in a conversation with a new key and updates the verifier'),
        ('unread_count',      'GET',  'Returns the total number of unread messages for the current user'),
    ]
)

heading2('1.5  User Flow')

bullet('User opens Messages → enters account password → page unlocks.')
bullet('User selects or starts a conversation.')
bullet_mixed([('New conversation: ', True, DARK), ('User chooses a passphrase, confirms it, and sets the key. The verifier is stored. The other participant must enter the same passphrase to read messages.', False, None)])
bullet_mixed([('Existing conversation: ', True, DARK), ('User enters the shared passphrase. The app decrypts the verifier to confirm the key is correct before showing messages.', False, None)])
bullet('Messages are decrypted locally in the browser and displayed. New messages are polled every 5 seconds.')
bullet('The lock button clears the key from memory, re-locking the conversation.')

heading2('1.6  Change Key Feature')

body('From inside an open conversation, the user can click the key icon to change the conversation passphrase. The process:')
bullet('User enters a new key and confirms it.')
bullet('The browser fetches all existing messages and decrypts them with the current key.')
bullet('Each message is re-encrypted with the new AES-GCM key derived from the new passphrase.')
bullet('The re-encrypted messages and a new verifier are sent to the server in a single request.')
bullet('The current session key is updated in memory — the conversation stays open.')
note('Security note: The other participant will need to be told the new key out-of-band. Until they enter it, they will see their messages as locked.')

heading2('1.7  Security Properties')

add_table(
    ['Property', 'Detail'],
    [
        ('Zero server-side plaintext',  'The server only stores ciphertext and IVs. It cannot read any message.'),
        ('Per-message IV',              'A fresh 12-byte IV is generated for every message, preventing IV reuse.'),
        ('Key never transmitted',       'The passphrase and derived AES key never leave the browser.'),
        ('Key verification',            'The verifier confirms key correctness without exposing the key to the server.'),
        ('Authorization on rekey',      'The rekey endpoint only updates messages where the requester is sender or recipient.'),
        ('Symmetric model',             'No asymmetric (RSA/public-key) components — the shared-key model is the only scheme in use.'),
    ]
)

page_break()

# ═══════════════════════════════════════════════════════════════════════════════
# SECTION 2 — HASH VISUALIZER
# ═══════════════════════════════════════════════════════════════════════════════
heading1('2. Hash Visualizer')

body('The Hash Visualizer lets users enter any password and instantly see it hashed with five different algorithms side by side. Its purpose is educational: to demonstrate how different hashing schemes compare in terms of security, speed, and suitability for password storage.')

heading2('2.1  Supported Algorithms')

add_table(
    ['Algorithm', 'Output Size', 'Status', 'GPU Speed (approx.)', 'Suitable for Passwords'],
    [
        ('MD5',    '128-bit / 32 hex chars', 'Broken',      '~10 billion/sec', 'No'),
        ('SHA-1',  '160-bit / 40 hex chars', 'Broken',      '~4 billion/sec',  'No'),
        ('SHA-256','256-bit / 64 hex chars', 'Too Fast',    '~3 billion/sec',  'No'),
        ('SHA-512','512-bit / 128 hex chars','Too Fast',    '~1.5 billion/sec','No'),
        ('bcrypt', '184-bit key',            'Recommended', '~20,000/sec',     'Yes'),
    ]
)

heading2('2.2  How It Works')

body('When the user submits a password via the form:')
bullet('PHP computes each hash server-side using native functions: md5(), sha1(), hash("sha256"), hash("sha512"), and password_hash() with PASSWORD_BCRYPT.')
bullet('The results are returned to the template and displayed in individual algorithm cards.')
bullet('The word and its MD5, SHA-1, SHA-256, and SHA-512 hashes are also saved to the hash_lookup table so they can be found by the Reverse Hash feature.')
note('bcrypt is intentionally excluded from hash_lookup because it is salted and produces a different hash on every run — lookup attacks against bcrypt are not possible.')

heading2('2.3  Why bcrypt Output Differs Each Time')

body('MD5, SHA-1, SHA-256, and SHA-512 are deterministic — the same input always produces the same output, matching any other tool. bcrypt is different by design:')
bullet('password_hash() generates a fresh random 16-byte salt on every call.')
bullet('That salt is embedded in the output string alongside the cost factor and the hash digest.')
bullet('Two bcrypt hashes of the same password are always different, defeating precomputed rainbow table attacks.')
bullet('Verification is done with password_verify(), not string comparison.')

heading2('2.4  Hash Lookup Side-Effect')

body('Every password entered in the Hash Visualizer is automatically stored in the hash_lookup table:')
code('Table   : hash_lookup')
code('Columns : plaintext, md5, sha1, sha256, sha512')
code('Unique  : plaintext (INSERT IGNORE prevents duplicates)')
body('This makes the Reverse Hash Lookup feature possible — see Section 3.')

heading2('2.5  Educational Content on the Page')

body('Below the hash output, the page displays four educational panels:')
bullet('How Password Hashing Works — one-way functions, salting, key stretching, determinism.')
bullet('How Hashes Get Cracked — brute force, dictionary attacks, rainbow tables, collision attacks.')
bullet('Choosing the Right Algorithm — bcrypt, Argon2id, avoiding MD5 / SHA-1.')
bullet('GDPR & Compliance — pseudonymisation, breach notification, data protection by design.')

page_break()

# ═══════════════════════════════════════════════════════════════════════════════
# SECTION 3 — REVERSE HASH LOOKUP
# ═══════════════════════════════════════════════════════════════════════════════
heading1('3. Reverse Hash Lookup')

body('The Reverse Hash Lookup feature demonstrates how rainbow-table attacks work in practice. Users paste any hash into the input field, and the system searches its internal lookup table for a matching plaintext word.')

heading2('3.1  How It Works')

body('When a hash is submitted:')
bullet('The server searches the hash_lookup table across all four hash columns (md5, sha1, sha256, sha512) for a row where any column matches the input.')
bullet('If a match is found, the original plaintext and the matched algorithm are returned.')
bullet('If no match is found, the user is informed that the hash is either not in the table or is a salted hash that cannot be reversed by lookup.')

heading2('3.2  API Endpoint  (reverse_hash_ajax.php)')

add_table(
    ['Parameter', 'Source', 'Description'],
    [
        ('hash', 'POST body', 'The hash string to look up. Lowercased and trimmed before querying.'),
    ]
)

body('Response fields:')
bullet_mixed([('success ', True, DARK), ('(bool) — whether the request was processed without error.', False, None)])
bullet_mixed([('found ', True, DARK), ('(bool) — true if a plaintext match was found.', False, None)])
bullet_mixed([('plaintext ', True, DARK), ('(string) — the original word (only present when found = true).', False, None)])
bullet_mixed([('algo ', True, DARK), ('(string) — which algorithm matched, e.g. "MD5", "SHA-256" (only present when found = true).', False, None)])

heading2('3.3  Database Query')

body('A single prepared statement searches all four columns in one query:')
code('SELECT plaintext,')
code('  CASE WHEN md5=? THEN "MD5" WHEN sha1=? THEN "SHA-1"')
code('       WHEN sha256=? THEN "SHA-256" WHEN sha512=? THEN "SHA-512" END AS algo')
code('FROM hash_lookup')
code('WHERE md5=? OR sha1=? OR sha256=? OR sha512=?')
code('LIMIT 1')

heading2('3.4  What This Demonstrates')

body('The feature is a practical demonstration of why unsalted hashes are dangerous:')
bullet('Any password hashed in the Hash Visualizer is immediately reversible by anyone who has access to this lookup table.')
bullet('This mirrors how real-world attackers use precomputed rainbow tables to crack leaked password databases within seconds.')
bullet_mixed([('bcrypt is immune ', True, GREEN), ('to this attack because its random salt means no two bcrypt hashes of the same password are alike — a lookup table entry would only ever match that one specific salted output.', False, None)])

heading2('3.5  Limitations')

bullet('Only words that have been hashed through the Hash Visualizer appear in the lookup table — it is not a full rainbow table.')
bullet('The lookup is exact-match only; partial or truncated hashes will not match.')
bullet('bcrypt hashes always return "no match" by design — they are not stored in hash_lookup.')
note('This limitation is intentional and educational: it shows that the coverage of a real rainbow table attack is bounded by what was precomputed, which is why password salting is so effective.')

# ═══════════════════════════════════════════════════════════════════════════════
# SAVE
# ═══════════════════════════════════════════════════════════════════════════════
out = r'C:\Users\Admin\Desktop\MindYourPasswordFinal\MindYourPassword_Feature_Documentation.docx'
doc.save(out)
print(f'Saved: {out}')
