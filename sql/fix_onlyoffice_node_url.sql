-- Run this SQL to update OnlyOffice Node.js server URL for Docker
UPDATE tool_integrations 
SET config = REPLACE(config, 'http://172.22.21.172:3010', 'http://host.docker.internal:3010')
WHERE tool_type = 'onlyoffice';
