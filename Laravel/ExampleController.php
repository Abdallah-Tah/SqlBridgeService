<?php

/**
 * Example Laravel Controller using SQL Server Bridge
 * 
 * Place this in app/Http/Controllers/ExampleSqlBridgeController.php
 */

namespace App\Http\Controllers;

use App\Services\SqlServerBridge;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Exception;

class ExampleSqlBridgeController extends Controller
{
    protected SqlServerBridge $sqlBridge;

    public function __construct()
    {
        // Initialize with default config from config/database.php
        $this->sqlBridge = new SqlServerBridge();
        
        // Or initialize with custom connection
        // $this->sqlBridge = SqlServerBridge::connection(
        //     host: '192.168.1.100',
        //     database: 'MyDatabase',
        //     username: 'sa',
        //     password: 'YourPassword'
        // );
    }

    /**
     * Test the SQL Bridge connection
     */
    public function testConnection(): JsonResponse
    {
        try {
            if ($this->sqlBridge->test()) {
                return response()->json([
                    'success' => true,
                    'message' => 'SQL Bridge is running'
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Cannot connect to SQL Bridge'
            ], 500);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all users from SQL Server
     */
    public function getUsers(): JsonResponse
    {
        try {
            $users = $this->sqlBridge->query("
                SELECT 
                    UserId,
                    Username,
                    Email,
                    CreatedAt
                FROM Users
                WHERE Active = 1
                ORDER BY CreatedAt DESC
            ");

            return response()->json([
                'success' => true,
                'data' => $users,
                'count' => count($users)
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user by ID
     */
    public function getUserById(int $id): JsonResponse
    {
        try {
            $users = $this->sqlBridge->query("
                SELECT 
                    UserId,
                    Username,
                    Email,
                    FirstName,
                    LastName,
                    CreatedAt
                FROM Users
                WHERE UserId = $id
            ");

            if (empty($users)) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $users[0]
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create a new user
     */
    public function createUser(Request $request): JsonResponse
    {
        $request->validate([
            'username' => 'required|string',
            'email' => 'required|email',
            'first_name' => 'required|string',
            'last_name' => 'required|string',
        ]);

        try {
            $username = addslashes($request->username);
            $email = addslashes($request->email);
            $firstName = addslashes($request->first_name);
            $lastName = addslashes($request->last_name);

            $rowsAffected = $this->sqlBridge->execute("
                INSERT INTO Users (Username, Email, FirstName, LastName, Active, CreatedAt)
                VALUES ('$username', '$email', '$firstName', '$lastName', 1, GETDATE())
            ");

            return response()->json([
                'success' => true,
                'message' => 'User created successfully',
                'rows_affected' => $rowsAffected
            ], 201);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user
     */
    public function updateUser(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'email' => 'sometimes|email',
            'first_name' => 'sometimes|string',
            'last_name' => 'sometimes|string',
        ]);

        try {
            $updates = [];
            
            if ($request->has('email')) {
                $email = addslashes($request->email);
                $updates[] = "Email = '$email'";
            }
            
            if ($request->has('first_name')) {
                $firstName = addslashes($request->first_name);
                $updates[] = "FirstName = '$firstName'";
            }
            
            if ($request->has('last_name')) {
                $lastName = addslashes($request->last_name);
                $updates[] = "LastName = '$lastName'";
            }

            if (empty($updates)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No fields to update'
                ], 400);
            }

            $updateSql = implode(', ', $updates);
            
            $rowsAffected = $this->sqlBridge->execute("
                UPDATE Users 
                SET $updateSql, UpdatedAt = GETDATE()
                WHERE UserId = $id
            ");

            if ($rowsAffected === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found or no changes made'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'rows_affected' => $rowsAffected
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete user (soft delete)
     */
    public function deleteUser(int $id): JsonResponse
    {
        try {
            $rowsAffected = $this->sqlBridge->execute("
                UPDATE Users 
                SET Active = 0, DeletedAt = GETDATE()
                WHERE UserId = $id
            ");

            if ($rowsAffected === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get sales report with aggregation
     */
    public function getSalesReport(Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date', date('Y-m-01'));
            $endDate = $request->input('end_date', date('Y-m-d'));

            $report = $this->sqlBridge->query("
                SELECT 
                    ProductName,
                    COUNT(*) as TotalOrders,
                    SUM(Quantity) as TotalQuantity,
                    SUM(Amount) as TotalAmount,
                    AVG(Amount) as AverageAmount,
                    MIN(SaleDate) as FirstSale,
                    MAX(SaleDate) as LastSale
                FROM Sales s
                INNER JOIN Products p ON s.ProductId = p.ProductId
                WHERE s.SaleDate BETWEEN '$startDate' AND '$endDate'
                GROUP BY ProductName
                ORDER BY TotalAmount DESC
            ");

            return response()->json([
                'success' => true,
                'data' => $report,
                'period' => [
                    'start_date' => $startDate,
                    'end_date' => $endDate
                ]
            ]);
            
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}

/**
 * Add these routes to your routes/api.php or routes/web.php:
 * 
 * Route::prefix('sqlbridge')->group(function () {
 *     Route::get('test', [ExampleSqlBridgeController::class, 'testConnection']);
 *     Route::get('users', [ExampleSqlBridgeController::class, 'getUsers']);
 *     Route::get('users/{id}', [ExampleSqlBridgeController::class, 'getUserById']);
 *     Route::post('users', [ExampleSqlBridgeController::class, 'createUser']);
 *     Route::put('users/{id}', [ExampleSqlBridgeController::class, 'updateUser']);
 *     Route::delete('users/{id}', [ExampleSqlBridgeController::class, 'deleteUser']);
 *     Route::get('reports/sales', [ExampleSqlBridgeController::class, 'getSalesReport']);
 * });
 */
