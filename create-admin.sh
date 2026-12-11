#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")"

if docker info >/dev/null 2>&1; then
    docker_cmd=(docker)
    standalone=(docker-compose)
else
    docker_cmd=(sudo docker)
    standalone=(sudo docker-compose)
fi

if "${docker_cmd[@]}" compose version >/dev/null 2>&1; then
    compose=("${docker_cmd[@]}" compose)
elif command -v docker-compose >/dev/null 2>&1; then
    compose=("${standalone[@]}")
else
    echo "Docker Compose is not installed."
    exit 1
fi

read -rp "Enter the username to promote: " username

if [[ -z "$username" ]]; then
    echo "Username cannot be empty."
    exit 1
fi

username_hex=$(printf '%s' "$username" | od -An -tx1 | tr -d ' \n')

result=$("${compose[@]}" exec -T db sh -c '
    mariadb -u root -p"$MARIADB_ROOT_PASSWORD" \
    --batch --skip-column-names GameReviewer
' <<SQL
UPDATE Users
SET Role = 'admin'
WHERE Username = CONVERT(0x${username_hex} USING utf8mb4);

SELECT Username, Role
FROM Users
WHERE Username = CONVERT(0x${username_hex} USING utf8mb4);
SQL
)

if [[ -z "$result" ]]; then
    echo "User not found."
    exit 1
fi

echo "Administrator privileges assigned successfully."
echo "$result"