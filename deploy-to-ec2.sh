#!/bin/bash

# Deployment script for AWS EC2
# Run this script on your EC2 instance for initial setup

set -e

echo "🚀 Starting deployment to AWS EC2..."

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Update system
echo -e "${YELLOW}Updating system packages...${NC}"
sudo apt-get update
sudo apt-get upgrade -y

# Install Docker
echo -e "${YELLOW}Installing Docker...${NC}"
if ! command -v docker &> /dev/null; then
    curl -fsSL https://get.docker.com -o get-docker.sh
    sudo sh get-docker.sh
    sudo usermod -aG docker $USER
    rm get-docker.sh
fi

# Install Docker Compose
echo -e "${YELLOW}Installing Docker Compose...${NC}"
if ! command -v docker-compose &> /dev/null; then
    sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
    sudo chmod +x /usr/local/bin/docker-compose
fi

# Create project directory
echo -e "${YELLOW}Setting up project directory...${NC}"
cd ~
if [ ! -d "repo-observer" ]; then
    git clone https://github.com/YOUR_USERNAME/repo-observer.git
fi

cd repo-observer

# Create .env file
echo -e "${YELLOW}Creating .env file...${NC}"
if [ ! -f ".env" ]; then
    cat > .env << EOF
DB_HOST=postgres
DB_PORT=5432
DB_NAME=repo_observer
DB_USER=app
DB_PASSWORD=$(openssl rand -base64 32)

DOCKER=true
MAILER_DSN=smtp://mailer:1025
MAILER_FROM=noreply@yourdomain.com

GITHUB_TOKEN=
APP_BASE_URL=http://$(curl -s http://169.254.169.254/latest/meta-data/public-ipv4)
EOF
    echo -e "${GREEN}Please edit .env file with your actual values${NC}"
fi

# Build and start containers
echo -e "${YELLOW}Building and starting Docker containers...${NC}"
docker-compose -f docker-compose.prod.yml build
docker-compose -f docker-compose.prod.yml up -d

# Wait for database to be ready
echo -e "${YELLOW}Waiting for database...${NC}"
sleep 10

# Run migrations
echo -e "${YELLOW}Running database migrations...${NC}"
docker-compose -f docker-compose.prod.yml exec -T app php bin/doctrine.php migrations:migrate --no-interaction

# Show status
echo -e "${YELLOW}Container status:${NC}"
docker-compose -f docker-compose.prod.yml ps

echo -e "${GREEN}✅ Deployment complete!${NC}"
echo -e "${GREEN}Your application is available at: http://$(curl -s http://169.254.169.254/latest/meta-data/public-ipv4)${NC}"
echo ""
echo -e "${YELLOW}Next steps:${NC}"
echo "1. Configure your domain DNS to point to this EC2 instance"
echo "2. Set up SSL certificate (use certbot for Let's Encrypt)"
echo "3. Update .env with production mailer settings"
echo "4. Add GitHub token to .env for higher API rate limits"