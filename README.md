# Test Task

This project provides a command-line mechanism to import product data from a CSV file (or other sources) into a MySQL database table.

### More details you can see in file *Task.md*
### Example of file to import *stock.csv*

---

## Setup

1. **Create database and base table**  
   Run the SQL script provided by the supplier to create the initial database and table:

```sql
-- Create database
CREATE DATABASE importTest;

USE importTest;

-- Create table for data
CREATE TABLE tblProductData (
  intProductDataId int(10) unsigned NOT NULL AUTO_INCREMENT,
  strProductName varchar(50) NOT NULL,
  strProductDesc varchar(255) NOT NULL,
  strProductCode varchar(10) NOT NULL,
  dtmAdded datetime DEFAULT NULL,
  dtmDiscontinued datetime DEFAULT NULL,
  stmTimestamp timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (intProductDataId),
  UNIQUE KEY (strProductCode)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COMMENT='Stores product data';
```

2. **Configure database connection**  
   Edit your Symfony environment file .env.local and set the DATABASE_URL according to your local setup:
```
DATABASE_URL="mysql://db_user:db_password@127.0.0.1:3306/importTest"
```
