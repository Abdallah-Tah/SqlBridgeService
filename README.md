# SQL Server Bridge for Laravel

This is a .NET-based bridge service that allows Laravel applications to connect to SQL Server databases.

## Setup

### 1. Configure the .NET Service

Update `appsettings.json` with your default SQL Server connection (optional):

```json
{
  "ConnectionStrings": {
    "SqlServer": "Server=YOUR_SQL_HOST;Database=YOUR_DB;User Id=YOUR_USER;Password=YOUR_PASSWORD;TrustServerCertificate=True;"
  }
}
```

### 2. Run the .NET Service

```bash
dotnet run --project SqlBridgeService
```

The service will run on `http://0.0.0.0:5152`

### 3. Laravel Integration

Copy the `Laravel/SqlServerBridge.php` file to your Laravel project at `app/Services/SqlServerBridge.php`

#### Option A: Using Environment Variables with Suffixes (Recommended)

Add to your `.env`:

```env
# SQL Bridge URL
SQLBRIDGE_URL=http://10.1.2.69:5152

# Connection 1 (default - no suffix)
DB_HOST=10.1.1.100
DB_DATABASE=DATABASE_NAME
DB_USERNAME=username
DB_PASSWORD=password

# Connection 2 (with _2 suffix)
DB_HOST_2=10.1.1.140
DB_DATABASE_2=USERS_DEV
DB_USERNAME_2=user_auth
DB_PASSWORD_2=38R8^aehK5e#

# Connection 3 (with _3 suffix)
DB_HOST_3=10.1.1.150
DB_DATABASE_3=INVENTORY
DB_USERNAME_3=inv_user
DB_PASSWORD_3=MyPassword123
```

#### Option B: Using Config File

Add to your `config/database.php`:

```php
'connections' => [
    // ... other connections
    'sqlsrv_bridge' => [
        'host' => env('DB_HOST', 'localhost'),
        'database' => env('DB_DATABASE', 'your_database'),
        'username' => env('DB_USERNAME', 'your_username'),
        'password' => env('DB_PASSWORD', 'your_password'),
        'bridge_url' => env('SQLBRIDGE_URL', 'http://localhost:5152'),
    ],
],
```

## Usage in Laravel

### Using Environment Variables with Suffixes (Simple & Clean)

```php
use App\Services\SqlServerBridge;

// Connect using default env variables (DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD)
$bridge = SqlServerBridge::env();
$users = $bridge->query("SELECT * FROM Users");

// Connect using env variables with '_2' suffix (DB_HOST_2, DB_DATABASE_2, etc.)
$bridge2 = SqlServerBridge::env('_2');
$users = $bridge2->query("SELECT * FROM Users WHERE Active = 1");

// Connect using env variables with '_3' suffix
$bridge3 = SqlServerBridge::env('_3');
$inventory = $bridge3->query("SELECT * FROM Products");
```

### Multiple Connections in Same Controller

```php
namespace App\Http\Controllers;

use App\Services\SqlServerBridge;

class DataSyncController extends Controller
{
    public function syncUsers()
    {
        // Get users from first database
        $db1 = SqlServerBridge::env('');
        $usersDb1 = $db1->query("SELECT * FROM Users");

        // Get users from second database
        $db2 = SqlServerBridge::env('_2');
        $usersDb2 = $db2->query("SELECT * FROM Users");

        // Sync logic here...
        
        return response()->json([
            'db1_count' => count($usersDb1),
            'db2_count' => count($usersDb2)
        ]);
    }
}
```

### Basic Usage

```php
use App\Services\SqlServerBridge;

// Using default configuration from config/database.php
$bridge = new SqlServerBridge();

// Test connection
if ($bridge->test()) {
    echo "Bridge is running!";
}

// Execute a SELECT query
$users = $bridge->query("SELECT * FROM Users WHERE Active = 1");

// Execute an INSERT/UPDATE/DELETE
$rowsAffected = $bridge->execute("UPDATE Users SET LastLogin = GETDATE() WHERE UserId = 123");
```

### Using Custom Connection

```php
use App\Services\SqlServerBridge;

$bridge = SqlServerBridge::connection(
    host: '192.168.1.100',
    database: 'MyDatabase',
    username: 'sa',
    password: 'MyPassword',
    bridgeUrl: 'http://localhost:5152'
);

$data = $bridge->query("SELECT * FROM Products");
```

### In a Controller

```php
namespace App\Http\Controllers;

use App\Services\SqlServerBridge;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected SqlServerBridge $sqlBridge;

    public function __construct()
    {
        // Use connection with '_2' suffix from .env
        $this->sqlBridge = SqlServerBridge::env('_2');
    }

    public function getSalesReport()
    {
        $sales = $this->sqlBridge->query("
            SELECT 
                ProductName, 
                SUM(Quantity) as TotalQuantity,
                SUM(Amount) as TotalAmount
            FROM Sales
            WHERE SaleDate >= DATEADD(month, -1, GETDATE())
            GROUP BY ProductName
        ");

        return response()->json($sales);
    }

    public function updateInventory(Request $request)
    {
        $sql = "
            UPDATE Inventory 
            SET Quantity = Quantity - {$request->quantity}
            WHERE ProductId = {$request->product_id}
        ";
        
        $affected = $this->sqlBridge->execute($sql);

        return response()->json([
            'success' => true,
            'rows_affected' => $affected
        ]);
    }
}
```

## API Endpoints

### GET /api/sql/test
Test if the bridge is running.

**Response:**
```json
{
    "status": "success",
    "message": "SQL Bridge is running."
}
```

### POST /api/sql/query
Execute a SELECT query.

**Request:**
```json
{
    "host": "sql-server-host",
    "database": "database_name",
    "username": "username",
    "password": "password",
    "sql": "SELECT * FROM Users"
}
```

**Response:**
```json
{
    "status": "success",
    "data": [
        {
            "UserId": 1,
            "Username": "john",
            "Email": "john@example.com"
        }
    ]
}
```

### POST /api/sql/execute
Execute an INSERT, UPDATE, or DELETE query.

**Request:**
```json
{
    "host": "sql-server-host",
    "database": "database_name",
    "username": "username",
    "password": "password",
    "sql": "UPDATE Users SET Active = 1 WHERE UserId = 1"
}
```

**Response:**
```json
{
    "status": "success",
    "rowsAffected": 1
}
```

## Complete Example with Your Configuration

Based on your `.env` setup:

```env
DB_CONNECTION_2=sqlsrv_2
SQLBRIDGE_URL=http://10.1.2.69:5152
DB_HOST_2=10.1.1.140
DB_DATABASE_2=USERS_DEV
DB_USERNAME_2=user_auth
DB_PASSWORD_2=38R8^aehK5e#
```

Usage:

```php
use App\Services\SqlServerBridge;

class UserController extends Controller
{
    public function getUsers()
    {
        // This will automatically use:
        // - SQLBRIDGE_URL for bridge URL
        // - DB_HOST_2, DB_DATABASE_2, DB_USERNAME_2, DB_PASSWORD_2 for connection
        $bridge = SqlServerBridge::env('_2');
        
        $users = $bridge->query("
            SELECT UserId, Username, Email, CreatedAt
            FROM Users
            WHERE Active = 1
            ORDER BY CreatedAt DESC
        ");

        return response()->json($users);
    }

    public function createUser(Request $request)
    {
        $bridge = SqlServerBridge::env('_2');
        
        $username = addslashes($request->username);
        $email = addslashes($request->email);
        
        $affected = $bridge->execute("
            INSERT INTO Users (Username, Email, CreatedAt)
            VALUES ('$username', '$email', GETDATE())
        ");

        return response()->json([
            'success' => true,
            'rows_affected' => $affected
        ]);
    }
}
```

## Security Notes

?? **Important Security Considerations:**

1. **Never expose this service directly to the internet** - Use it only in trusted internal networks
2. **Use HTTPS in production** - Configure SSL certificates for the bridge
3. **Implement authentication** - Add API keys or JWT tokens for production use
4. **SQL Injection** - Always use parameterized queries when possible
5. **Network Security** - Use firewalls to restrict access to the bridge service
6. **Credentials** - Store SQL Server credentials securely using Laravel's encrypted env values

## Troubleshooting

### Connection Issues
- Ensure the .NET service is running
- Check firewall rules allow port 5152
- Verify SQL Server allows remote connections
- Check SQL Server authentication mode

### CORS Issues
If accessing from a different domain, the CORS policy in `Program.cs` may need adjustment.

### Timeout Issues
Large queries may timeout. Adjust the timeout in the Laravel service:
```php
$response = Http::timeout(60)->post(...);
