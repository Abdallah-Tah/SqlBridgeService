using Microsoft.Data.SqlClient;
using System.Data;

namespace SqlBridgeService.Services
{
    public class SqlService
    {
        public async Task<List<Dictionary<string, object?>>> QueryAsync(string host, string database, string user, string pass, string sql)
        {
            var connectionString =
                $"Server={host};Database={database};User Id={user};Password={pass};TrustServerCertificate=True;";

            using var conn = new SqlConnection(connectionString);
            await conn.OpenAsync();

            using var cmd = new SqlCommand(sql, conn);
            using var reader = await cmd.ExecuteReaderAsync();

            var results = new List<Dictionary<string, object?>>();
            
            while (await reader.ReadAsync())
            {
                var row = new Dictionary<string, object?>();
                for (int i = 0; i < reader.FieldCount; i++)
                {
                    var value = reader.GetValue(i);
                    row[reader.GetName(i)] = value is DBNull ? null : value;
                }
                results.Add(row);
            }

            return results;
        }

        public async Task<int> ExecuteAsync(string host, string database, string user, string pass, string sql)
        {
            var connectionString =
                $"Server={host};Database={database};User Id={user};Password={pass};TrustServerCertificate=True;";

            using var conn = new SqlConnection(connectionString);
            await conn.OpenAsync();

            using var cmd = new SqlCommand(sql, conn);
            return await cmd.ExecuteNonQueryAsync();
        }
    }
}
