namespace SqlBridgeService.Models;

public class SqlRequest
{
    public string Host { get; set; } = string.Empty;
    public string Database { get; set; } = string.Empty;
    public string Username { get; set; } = string.Empty;
    public string Password { get; set; } = string.Empty;
    public string Sql { get; set; } = string.Empty;
}
