var builder = WebApplication.CreateBuilder(args);

// Allow LAN access
builder.WebHost.ConfigureKestrel(options =>
{
    options.ListenAnyIP(5152);
});

// Add CORS for Laravel
builder.Services.AddCors(options =>
{
    options.AddPolicy("LaravelPolicy", policy =>
    {
        policy.AllowAnyOrigin()
              .AllowAnyMethod()
              .AllowAnyHeader();
    });
});

builder.Services.AddControllers()
    .AddJsonOptions(options =>
    {
        options.JsonSerializerOptions.PropertyNamingPolicy = null; // Keep original casing
    });

builder.Services.AddEndpointsApiExplorer();
builder.Services.AddSwaggerGen();

// REGISTER YOUR SERVICE HERE
builder.Services.AddSingleton<SqlBridgeService.Services.SqlService>();

var app = builder.Build();

// Enable CORS
app.UseCors("LaravelPolicy");

app.UseSwagger();
app.UseSwaggerUI();

app.MapControllers();

app.Run();
