#!/bin/bash

# 2024-11-07
# update garden_reds
# this script is run when the container is started, or restarted as it is now in the deploy script
# and run directly when there is a git push

echo ""
echo "##################################"
echo "Updating gardenREDS front end ..."
echo "Time: $(date)"
echo ""

npm install
npm run build
node garden-server.js # do not use & for background

echo ""
echo "gardenREDS update complete"
echo "Time: $(date)"
echo "################################"
echo ""

