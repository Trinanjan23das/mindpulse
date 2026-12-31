# MindPulse

A mental health self-check and support web app. The idea is "a friend, not a counsellor".

> MindPulse is a student project. It does not diagnose or treat any condition, and its questions are not clinically validated. If you are in India and need support, call Tele-MANAS on 14416.

## Features
- Registration, login and password reset
- AI companion chat that detects mood and topic, including Romanized Hindi and Bengali
- Self-check for six age groups, with matching resources
- Progress tracking and session history
- Session booking that prevents double booking

## Safety
Messages are checked for signs of crisis first. If a message is flagged, it does not go to the AI model. The user gets a fixed reply with the Tele-MANAS helpline.

## Built with
| Part | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP 8 |
| Database | MySQL |
| Text analysis | Python (Flask, VADER and a custom word list), with a PHP fallback |
| Chat replies | LLM through the Groq API (optional) |

## Folders
- `public/`: website pages
- `database/`: tables and sample data
- `python_ai/`: text analysis service

## How to run
1. Install XAMPP and start Apache and MySQL
2. Put this project in `htdocs/mindpulse`
3. Import `database/schema.sql` in phpMyAdmin
4. Copy `.env.example` to `.env` and fill in your settings
5. Open `http://localhost/mindpulse/public/`

Optional: run `pip install -r requirements.txt` and `python app.py` inside `python_ai`.

## Security
Hashed passwords, prepared statements and CSRF tokens.

## Limitations
- Not tested with real users or reviewed by a mental health professional
- Crisis detection uses word patterns, so it can miss messages

## Team
Team Lumen: Trinanjan Das and Swastika Das, B.Tech IT, IEM Kolkata. AI assistants were used for coding help.
