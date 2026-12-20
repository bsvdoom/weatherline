create database weather;
use weather;

create table cities (
    id int primary key,
    name varchar(255) not null,
    region enum("Transdanubia", "Central Hungary", "Northern Hungary and the Great Plain") not null
);

create table maximum_temperatures (
    city_id int not null, 
    date bigint not null,
    max_temp float not null comment "Maximum temperature in degrees Celsius"
);

create table minimum_temperatures (
    city_id int not null, 
    date bigint not null,
    min_temp float not null comment "Minimum temperature in degrees Celsius"
);

create table precipitation (
    city_id int not null, 
    date bigint not null,
    precipitation float not null comment "Precipitation in millimeters"
);
