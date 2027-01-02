# MindPulse

A mental health self-check and support web app. The idea is "a friend, not a counsellor".

> MindPulse is a student project. It does not diagnose or treat any condition, and its questions are not clinically validated. If you are in India and need support, call Tele-MANAS on 14416.

## Features
- Registration, login and password reset
- AI companion chat that detects mood and topic, including Romanized Hindi and Bengali
- Self-check for six age groups, with matching resources
- Progress tracking and session history
- Session booking that prevents double booking

## Screenshots
Taken with a made-up account. The professionals shown are sample data, not real people.

| Dashboard | AI chat |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![AI chat](docs/screenshots/chat.png) |

| Self-check result | Progress |
|---|---|
| ![Self-check result](docs/screenshots/self_check_result.png) | ![Progress](docs/screenshots/progress.png) |

![Professional support](docs/screenshots/support.png)

## Safety
Every message is checked for signs of crisis first. If a message is flagged, the user gets a fixed reply with the Tele-MANAS helpline instead of an AI-written one. If the optional LLM is on, recent chat history, including flagged messages, is sent to the LLM provider with the user's next message.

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
- `docs/screenshots/`: pictures of the app
- [`report/`](report/MindPulse_Report.pdf): project report (PDF)
- [`slides/`](slides/MindPulse_Slides.pptx): presentation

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
- The app does not send emails, so password reset only works when running locally

## Team
Team Lumen: Trinanjan Das and Swastika Das, B.Tech IT, IEM Kolkata. AI assistants were used for coding help.

### Team Contributions
**Swastika Das** : project idea and topic selection, research, workflow, DFD and UML diagrams, choice of the Incremental SDLC model, and planning the web app's features, including the chatbot, self-checks by age group, counsellor list, Tele-MANAS helpline and later improvements.

**Trinanjan Das** : web app development in PHP, MySQL and Python, chatbot and LLM setup, testing, and the GitHub repository.
