FROM python:3.12-slim

WORKDIR /app

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Only what the API needs at run time: the code and the packaged model bundle.
COPY app.py .
COPY models ./models

# Listen on all interfaces inside the container (the host reaches it through the published port).
ENV FLASK_HOST=0.0.0.0
EXPOSE 5000

CMD ["python", "app.py"]
