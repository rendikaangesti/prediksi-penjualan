FROM php:8.2-apache

# Install system dependencies, PHP MySQL extensions, and Python 3
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    python3 \
    python3-pip \
    python3-venv \
    && docker-php-ext-install pdo pdo_mysql \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Create isolated Python virtual environment for ML dependencies
RUN python3 -m venv /opt/venv
ENV PATH="/opt/venv/bin:$PATH"
ENV PYTHON_BIN="/opt/venv/bin/python"

COPY requirements.txt /tmp/requirements.txt
RUN pip install --no-cache-dir --upgrade pip \
    && pip install --no-cache-dir -r /tmp/requirements.txt \
    && rm /tmp/requirements.txt

# Copy application source
COPY . /var/www/html/

# Allow Apache (www-data) to write prediction output JSON and error logs
RUN mkdir -p /var/www/html/python \
    && chown -R www-data:www-data /var/www/html/python \
    && chmod -R 775 /var/www/html/python

# Configure Apache to listen on PORT (default 7860 for Hugging Face Spaces)
ENV PORT=7860
EXPOSE 7860

CMD ["/bin/sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf && sed -i \"s/:80>/:${PORT}>/g\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"]
