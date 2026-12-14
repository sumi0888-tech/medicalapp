class SqlServerRepository{
 constructor(config){this.config=config;}
 async test(){throw Error('SQL Server adapter not implemented: clinic schema and approved queries required');}
 async register(){throw Error('SQL Server registration mapping required');}
 async appointment(){throw Error('SQL Server appointment/token procedure required');}
 async cancel(){throw Error('SQL Server cancellation mapping required');}
 async masters(){throw Error('SQL Server master mapping required');}
 async tokens(){throw Error('SQL Server token mapping required');}
 async close(){}
}
module.exports=SqlServerRepository;
