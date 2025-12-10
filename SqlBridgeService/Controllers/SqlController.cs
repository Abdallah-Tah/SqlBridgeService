using Microsoft.AspNetCore.Mvc;
using SqlBridgeService.Services;
using SqlBridgeService.Models;

namespace SqlBridgeService.Controllers;

[ApiController]
[Route("api/[controller]")]
public class SqlController : ControllerBase
{
    private readonly SqlService _sql;
    private readonly ILogger<SqlController> _logger;

    public SqlController(SqlService sql, ILogger<SqlController> logger)
    {
        _sql = sql;
        _logger = logger;
    }

    [HttpGet("test")]
    public IActionResult Test()
    {
        return Ok(new { status = "success", message = "SQL Bridge is running." });
    }

    [HttpPost("query")]
    public async Task<IActionResult> Query([FromBody] SqlRequest req)
    {
        try
        {
            if (string.IsNullOrWhiteSpace(req.Host) || string.IsNullOrWhiteSpace(req.Database) ||
                string.IsNullOrWhiteSpace(req.Username) || string.IsNullOrWhiteSpace(req.Sql))
            {
                return BadRequest(new { status = "error", message = "Missing required fields" });
            }

            var result = await _sql.QueryAsync(
                req.Host, req.Database, req.Username, req.Password, req.Sql
            );
            return Ok(new { status = "success", data = result });
        }
        catch (Exception ex)
        {
            _logger.LogError(ex, "Error executing query");
            return StatusCode(500, new { status = "error", message = ex.Message });
        }
    }

    [HttpPost("execute")]
    public async Task<IActionResult> Execute([FromBody] SqlRequest req)
    {
        try
        {
            if (string.IsNullOrWhiteSpace(req.Host) || string.IsNullOrWhiteSpace(req.Database) ||
                string.IsNullOrWhiteSpace(req.Username) || string.IsNullOrWhiteSpace(req.Sql))
            {
                return BadRequest(new { status = "error", message = "Missing required fields" });
            }

            var rows = await _sql.ExecuteAsync(
                req.Host, req.Database, req.Username, req.Password, req.Sql
            );
            return Ok(new { status = "success", rowsAffected = rows });
        }
        catch (Exception ex)
        {
            _logger.LogError(ex, "Error executing command");
            return StatusCode(500, new { status = "error", message = ex.Message });
        }
    }
}
