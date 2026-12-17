USE [dbHRDprd]
GO
/****** Object:  StoredProcedure [dbo].[spPAValidasiCuti40]    Script Date: 10/12/2026 15.00.17 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
/*
13.04.2013 awalnya hanya hutang hitung cuti thnlalu saja, skrg ditmbah duathnlalu
07.11.2016 tambah @NIK u cek cuti saat input absences di PA30 dan TMPopup 
250120	tambah tmpCF11 dinamis
*/



ALTER PROCEDURE [dbo].[spPAValidasiCuti40](
	@Comp as varchar(4),
	@Plant as varchar(4),
	@Tahun as varchar(4),
	@NIK as varchar(10)=null,
	@tmp as char(1)=null
)
AS
BEGIN
	set nocount on
	set dateformat dmy
	-- init tahun lalu
	CREATE TABLE #tr_thnlalu(
		[PersonnelNo] [varchar](20) NOT NULL,
		[FirstName] [varchar](50) NULL,
		[MarFrom] [datetime] NULL,
		[JmlCuti] [int] NULL,
		[JmlCutiBersama] [int] NULL,
		[CutiPakai] [int] NOT NULL,
		[SisaCuti] [int] NULL)
	CREATE UNIQUE CLUSTERED INDEX tr_thnlalu_1 on #tr_thnlalu (PersonnelNo)
	
	Declare @ThnLalu as varchar(4)
	set @ThnLalu = (Cast(@Tahun As Int) - 1)
	
	Insert Into #tr_thnlalu exec spPAValidasiCuti20 @Comp,@Plant,@ThnLalu,@NIK

	-- print @ThnLalu
	
	-- init dua tahun lalu
	CREATE TABLE #tr_duathnlalu(
		[PersonnelNo] [varchar](20) NOT NULL,
		[FirstName] [varchar](50) NULL,
		[MarFrom] [datetime] NULL,
		[JmlCuti] [int] NULL,
		[JmlCutiBersama] [int] NULL,
		[CutiPakai] [int] NOT NULL,
		[SisaCuti] [int] NULL)
	CREATE UNIQUE CLUSTERED INDEX tr_duathnlalu_1 on #tr_duathnlalu (PersonnelNo)

	Declare @DuaThnLalu as varchar(4)
	set @DuaThnLalu = (Cast(@ThnLalu As Int) - 1)

	Insert Into #tr_duathnlalu exec spPAValidasiCuti20 @Comp,@Plant,@DuaThnLalu,@NIK

	-- print @DuaThnLalu

	-- init tahun ini
	CREATE TABLE #tr(
		[PersonnelNo] [varchar](20) NOT NULL,
		[FirstName] [varchar](50) NULL,
		[MarFrom] [datetime] NULL,
		[JmlCuti] [int] NULL,
		[JmlCutiBersama] [int] NULL,
		[CutiPakai] [int] NOT NULL,
		[SisaCuti] [int] NULL)
	CREATE UNIQUE CLUSTERED INDEX tr1_1 on #tr (PersonnelNo)

	Insert Into #tr exec spPAValidasiCuti20 @Comp,@Plant,@Tahun,@NIK

	--update tglmasuk jika mutasi ganti nik ke PT.Anda
--	declare @All as int
--	set @All = (select JmlCuti from PACuti10 where Comp = @Comp and Convert(varchar(4),ValidFrom,112) = @Tahun)
--	update #tr set marfrom=t3.marfrom
--	from #tr t1 with(nolock) left outer join paorgassignment30 t2 with(nolock) on t1.personnelno=t2.newpersonnelno inner join papersonaldata t3 with(nolock) on t2.personnelno=t3.personnelno where 	
--		t2.status=1 and t3.status=1 and t2.newcomp='0004'
--	--update jml cuti jika mutasi ganti nik ke PT.Anda	
--	update #tr set JmlCuti = case Year(MarFrom) 
--								when Cast(@Tahun as Int) then 0 
--								when (Cast(@Tahun as Int) - 1) then (@All - Month(MarFrom) + 1)
--								else @All end

	----update tgl masuk u yg mutasi ganti nik
	--update #tr set MarFrom = isnull(t2.marfrom,t0.marfrom) 
	--from #tr t0 with(nolock) left outer join
	--	PAOrgAssignment30 t1 with(nolock) on t0.personnelno=t1.newpersonnelno and t1.status=1  inner join 
	--	PAPersonalData t2 with(nolock) on t1.PersonnelNo=t2.Personnelno and t2.status=1  
		

		
	--jika belum 1 thn -1 jmlcuti=0
--	select * from #tr
	Update #tr set JmlCuti = 0, SisaCuti = 0
		where convert(varchar(8),MarFrom,112) > convert(varchar(8),dateadd(year,-1,getdate()),112)
--	select * from #tr
	
	declare @PersonnelNo as varchar(10),
			@JumlahHutangCuti as int	
	set @PersonnelNo =''
	set @JumlahHutangCuti ='0'

	declare cs1 cursor 
	for select PersonnelNo,SisaCuti from #tr_duathnlalu
		where SisaCuti < 0

	Open cs1
	Fetch Next from cs1
	into @PersonnelNo, @JumlahHutangCuti

	While (@@FETCH_STATUS = 0)
	Begin
--		print '@PersonnelNo = '+@PersonnelNo
--		print '@JumlahHutangCuti = '+cast(@JumlahHutangCuti as int)
		Update #tr_thnlalu set CutiPakai = CutiPakai + Abs(@JumlahHutangCuti),
						SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai - Abs(@JumlahHutangCuti)
			where PersonnelNo = @PersonnelNo

		Fetch Next from cs1
		into @PersonnelNo, @JumlahHutangCuti
	End

	--
	set @PersonnelNo =''
	set @JumlahHutangCuti ='0'
	
	--160910 anna kl tgl masuk 1900-01-01 dibuat 2999-01-01 aja biar tdk dpt jatah cuti
	Update #tr set MarFrom='2999-01-01' where 
		MarFrom='1900-01-01'

	declare cs2 cursor 
	for select PersonnelNo,SisaCuti from #tr_thnlalu
		where SisaCuti < 0

	Open cs2
	Fetch Next from cs2
	into @PersonnelNo, @JumlahHutangCuti

	While (@@FETCH_STATUS = 0)
	Begin
		Update #tr set CutiPakai = CutiPakai + Abs(@JumlahHutangCuti),
						SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai - Abs(@JumlahHutangCuti)
			where PersonnelNo = @PersonnelNo

		Fetch Next from cs2
		into @PersonnelNo, @JumlahHutangCuti
	End
	
	--

	Update #tr set JmlCuti = 0, SisaCuti = 0 where 
		convert(varchar(8),MarFrom,112) > convert(varchar(8),dateadd(year,-1,getdate()),112)
	
	--
	
	--if isnull(@NIK,'')='' 
	--begin	
	--	select PersonnelNo,FirstName,MarFrom,JmlCuti,JmlCutiBersama,CutiPakai,SisaCuti from #tr
	--end	
	--else
	--begin
	--	select PersonnelNo,FirstName,MarFrom,JmlCuti,JmlCutiBersama,CutiPakai,SisaCuti from #tr where
	--	personnelno=@NIK
	--end
	
	select personnelno into #tr_inputsalah from paabsences where
	year(validfrom)=@Tahun and validfrom>enddate and absencetype='1100' and status=1 

	--if not exists (SELECT name FROM tempdb..sysobjects WHERE name like 'dbTEMP.dbo.tmpCF11') 
	if object_id('dbTEMP.dbo.tmpCF11', 'U') is null
	begin
		print 'table tdk ada, create baru'
		create table [dbTEMP].[dbo].[tmpCF11](
			[PersonnelNo] [varchar](20) NOT NULL,
			[FirstName] [varchar](50) NULL,
			[MarFrom] [datetime] NULL,
			[JmlCuti] [int] NULL,
			[JmlCutiBersama] [int] NULL,
			[CutiPakai] [int] NOT NULL,
			[SisaCuti] [int] NULL
		) ON [PRIMARY]
	end
	else 
	begin
		print 'table ada'
		--select * from dbTEMP.dbo.tmpCF11
	end

	if isnull(@tmp,'')='1' 
	begin
		delete dbTEMP.dbo.tmpCF11
		insert into dbTEMP.dbo.tmpCF11
			select PersonnelNo,FirstName,MarFrom,JmlCuti,JmlCutiBersama,CutiPakai,SisaCuti from #tr where
			personnelno=@NIK
	end
	else
	begin
		select PersonnelNo,FirstName,MarFrom,JmlCuti,JmlCutiBersama,CutiPakai,SisaCuti from #tr a where
		not exists(select 1 from #tr_inputsalah with(nolock) where personnelno=a.personnelno)
	end
END



/*
select tglmasuk,* from karyawan where personnelno='37715'	--2025-02-20 00:00:00.000


															--jatahcuti	pakai	sisa
exec spPAValidasiCuti20 '0002','2000','2024','37715'		--				
exec spPAValidasiCuti20 '0002','2000','2025','37715'		--0			1		-1
exec spPAValidasiCuti20 '0002','2000','2026','37715'		--11		7		4
--kesimpulan
exec spPAValidasiCuti40 '0002','2000','2026','37715'		--11		8		3



select PersonnelNo,Tipe='Cuti',Start=ValidFrom,Finish=EndDate,Day=datediff(day,validfrom,enddate)+1,Status,* from paabsences where
personnelno='37715' and absencetype='1100' and year(validfrom)>='2025' 

select * from paorgassignment30 where
newpersonnelno='33034'

select marfrom,tglket,* from papersonaldata where
--update papersonaldata set tglket='2018-11-01' where
personnelno='35704' and status=1

select dbo.fcGetTglMasukSblmMutasi('35704')
--'2018-11-01'

Tgl			NIK		Keterangan
2015-09-01	33034	Pertama kali masuk di SPS Area 2021
2018-11-01	82008	Mutasi ke Kop Area 7121 dari NIK 33034 menjadi 82008
2020-01-01	35704	Mutasi ke SPS Area 2121 dari NIK 82008 menjadi 35704

jd th 2018 bisa input cuti krn itu 
exec spPAValidasiCuti20 '0002','2013','2019'
exec spPAValidasiCuti40 '0002','2111','2020','35650','1'
select * from dbTEMP.dbo.tmpCF11

kl ada yg input salah
select * from paabsences where
--update paabsences set status=0 where
year(validfrom)='2019' and validfrom>enddate and absencetype='1100' and personnelno='35650'  and status=1 

select * from paabsences where
validfrom>enddate and absencetype='1100' and personnelno='35704'  and status=1 
*/