// Windows .NET Framework helper. Reads one JSON request on stdin, executes
// one parameterized SQL batch against the default local SQL Server instance,
// and replies on stdout. Never accepts a remote server or command-line secrets.
using System;
using System.Collections.Generic;
using System.Data;
using System.Data.SqlClient;
using System.Globalization;
using System.Security;
using System.Text;
using System.Text.RegularExpressions;
using System.Web.Script.Serialization;

internal static class LegacySqlClient
{
    private static readonly JavaScriptSerializer Json = new JavaScriptSerializer {
        MaxJsonLength = 64 * 1024 * 1024, RecursionLimit = 32
    };
    private static string Required(Dictionary<string,object> request, string key)
    {
        object value;
        if (!request.TryGetValue(key, out value) || !(value is string) ||
            String.IsNullOrWhiteSpace((string)value)) throw new ArgumentException();
        return (string)value;
    }
    private static object JsonValue(object value)
    {
        if (value == DBNull.Value) return null;
        if (value is DateTime) return ((DateTime)value).ToString("yyyy-MM-dd", CultureInfo.InvariantCulture);
        if (value is byte[]) return Convert.ToBase64String((byte[])value);
        if (value is Guid) return value.ToString();
        return value;
    }
    private static void Bind(SqlCommand command, string name, object value)
    {
        if (!Regex.IsMatch(name, @"\A[A-Za-z_][A-Za-z0-9_]{0,127}\z")) throw new ArgumentException();
        SqlParameter p;
        if (value == null) { p = command.Parameters.Add("@" + name, SqlDbType.NVarChar, -1); p.Value = DBNull.Value; }
        else if (value is string) { p = command.Parameters.Add("@" + name, SqlDbType.NVarChar, -1); p.Value = value; }
        else if (value is int) { p = command.Parameters.Add("@" + name, SqlDbType.Int); p.Value = value; }
        else if (value is long) { p = command.Parameters.Add("@" + name, SqlDbType.BigInt); p.Value = value; }
        else if (value is bool) { p = command.Parameters.Add("@" + name, SqlDbType.Bit); p.Value = value; }
        else if (value is decimal) { p = command.Parameters.Add("@" + name, SqlDbType.Decimal); p.Value = value; }
        else if (value is double) { p = command.Parameters.Add("@" + name, SqlDbType.Float); p.Value = value; }
        else throw new ArgumentException();
    }
    private static int Reply(bool ok, object rows, string code)
    {
        Console.Write(Json.Serialize(new { ok = ok, recordset = rows, code = code }));
        return ok ? 0 : 1;
    }
    public static int Main()
    {
        Console.InputEncoding = new UTF8Encoding(false);
        Console.OutputEncoding = new UTF8Encoding(false);
        try
        {
            string input = Console.In.ReadToEnd();
            if (input.Length > 1024 * 1024) return Reply(false, null, "SQL_LEGACY_REQUEST_TOO_LARGE");
            var request = Json.DeserializeObject(input) as Dictionary<string,object>;
            if (request == null) throw new ArgumentException();
            string mode = Required(request, "mode"), statement = Required(request, "statement");
            if (mode != "query" && mode != "procedure") throw new ArgumentException();
            if (mode == "procedure" && !Regex.IsMatch(statement, @"\A[A-Za-z_][A-Za-z0-9_]*\.[A-Za-z_][A-Za-z0-9_]*\z")) throw new ArgumentException();
            string user = Required(request, "user"), password = Required(request, "password");
            string database = Required(request, "database");
            var builder = new SqlConnectionStringBuilder {
                DataSource = "lpc:" + Environment.MachineName,
                InitialCatalog = database,
                ConnectTimeout = 15,
                Pooling = false,
                IntegratedSecurity = false
            };
            var rows = new List<Dictionary<string,object>>();
            using (var secure = new SecureString())
            {
                foreach (char c in password) secure.AppendChar(c);
                secure.MakeReadOnly();
                using (var connection = new SqlConnection(builder.ConnectionString, new SqlCredential(user, secure)))
                {
                    connection.Open();
                    using (var command = connection.CreateCommand())
                    {
                        command.CommandText = statement;
                        command.CommandTimeout = 60;
                        command.CommandType = mode == "procedure" ? CommandType.StoredProcedure : CommandType.Text;
                        var parameters = request["params"] as Dictionary<string,object>;
                        if (parameters == null) throw new ArgumentException();
                        foreach (var pair in parameters) Bind(command, pair.Key, pair.Value);
                        using (var reader = command.ExecuteReader())
                        {
                            int returnedSets = 0;
                            do
                            {
                                if (reader.FieldCount == 0) continue;
                                if (++returnedSets > 1) return Reply(false, null, "SQL_LEGACY_MULTIPLE_RESULTSETS");
                                while (reader.Read())
                                {
                                    var row = new Dictionary<string,object>(StringComparer.OrdinalIgnoreCase);
                                    for (int i = 0; i < reader.FieldCount; i++)
                                        row.Add(reader.GetName(i), JsonValue(reader.GetValue(i)));
                                    rows.Add(row);
                                }
                            } while (reader.NextResult());
                            if (returnedSets != 1) return Reply(false, null, "SQL_LEGACY_RESULTSET_MISSING");
                        }
                    }
                }
            }
            return Reply(true, rows, null);
        }
        catch (SqlException ex)
        {
            // Numeric error codes only; never return unredacted SQL or credentials.
            string code = ex.Number == 18456 ? "SQL_LEGACY_LOGIN_FAILED" :
                          ex.Number == 4060 ? "SQL_LEGACY_DATABASE_ACCESS_DENIED" :
                          ex.Number == -2 ? "SQL_LEGACY_TIMEOUT" :
                          "SQL_LEGACY_ERROR_" + Math.Abs((long)ex.Number).ToString(CultureInfo.InvariantCulture);
            return Reply(false, null, code);
        }
        catch { return Reply(false, null, "SQL_LEGACY_FAILED"); }
    }
}
