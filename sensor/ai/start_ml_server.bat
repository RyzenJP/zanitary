@echo off
echo ============================================================
echo 🚀 STARTING WATER QUALITY ML PREDICTION SERVER
echo ============================================================
echo.
echo Installing required packages...
pip install flask flask-cors pandas numpy scikit-learn mysql-connector-python joblib --quiet
echo.
echo ============================================================
echo 📊 Starting ML Server on http://localhost:5000
echo ============================================================
echo.
echo Press Ctrl+C to stop the server
echo.
cd /d "%~dp0"
python ml_server.py
pause

