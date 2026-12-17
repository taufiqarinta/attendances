USE [dbHRDprd]
GO
/****** Object:  StoredProcedure [dbo].[spPAValidasiCuti20]    Script Date: 10/12/2026 15.03.45 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO













ALTER PROCEDURE [dbo].[spPAValidasiCuti20](
	@Comp as varchar(4),
	@Plant as varchar(4),
	@Tahun as varchar(4),
	@NIK as varchar(10)=null
)
AS
BEGIN
	set dateformat dmy
	declare @All int,@Pub int,
			@St10 varchar(50)
	
	select @All=JmlCuti,@Pub=JmlCutiBersama	from PACuti10 with(nolock) where Comp = @Comp and Convert(varchar(4),ValidFrom,112) = @Tahun
	set @St10 = (select St10 from Plant with(Nolock) where Code = @Plant and Status = 1)

	set @NIK=isnull(@NIK,'%')
	select t1.PersonnelNo, FirstName = dbo.fcGetMixedSentences(t1.FirstName), t1.MarFrom,
		CutiPakai = isNull(f1.Qty,0), JmlCuti = @All, JmlCutiBersama = @Pub, t1.EEGroup,
		LamaKerja=isnull(datediff(month, MarFrom,getdate()),0),
		LamaKerjaKontrakKe1=isnull(datediff(month, f2.AwalKontrakKe1,getdate()),0),
		LamaKontrakKe1=isnull(f2.LamaKontrakKe1,0),
		AwalKontrakKe1=isnull(f2.AwalKontrakKe1,'1/1/2999'),
		AkhirKontrakKe1=isnull(f2.AkhirKontrakKe1,'1/1/2999')
	into #trCuti
	from PAPersonalData t1 with(nolock) 
	outer apply fcGetJumlahCuti(t1.PersonnelNo,@Tahun) f1 
	outer apply fcGetJumlahCutiKontrak(t1.PersonnelNo) f2
	where t1.Comp = @Comp and t1.PA = @Plant and t1.Status = 1 and t1.PersonnelNo not like 'A%'
	and t1.PersonnelStatus Not In ('Leaving','Retired')		
	and t1.PersonnelNo like @NIK	
	
	--update tgl masuk u yg mutasi ganti nik
	--update #trCuti set MarFrom = isnull(t2.marfrom,t0.marfrom) 
	--from #trCuti t0 with(nolock) left outer join
	--	PAOrgAssignment30 t1 with(nolock) on t0.personnelno=t1.newpersonnelno and t1.status=1  inner join 
	--	PAPersonalData t2 with(nolock) on t1.PersonnelNo=t2.Personnelno and t2.status=1  
	--update #trCuti set MarFrom = (select dbo.fcGetTglMasukSblmMutasi(personnelno))	where
	--	eegroup = 'KRYW'
	
	
	update #trCuti set MarFrom = isnull((select dbo.fcGetTglMasukSblmMutasi(personnelno)),'1/1/2999')
		
	update #trCuti set AwalKontrakKe1 = isnull((select dbo.fcGetTglMasukSblmMutasi(personnelno)),AwalKontrakKe1) where	eegroup = 'KTRK'
	
	--select * from #trCuti 
	If @St10 in ('Online')
		select PersonnelNo, FirstName, MarFrom, JmlCuti, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai from
		(select PersonnelNo, FirstName, MarFrom, JmlCuti = case Year(MarFrom) 
															when Cast(@Tahun as Int) then 0 
															when (Cast(@Tahun as Int) - 1) then (@All - Month(MarFrom) + 1)
															else @All end,
			 JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai, EEGroup from
		(select PersonnelNo, FirstName, MarFrom, CutiPakai, JmlCuti, JmlCutiBersama ,EEGroup
			from #trCuti with(nolock) 
			where EEGroup = ('KRYW') 
		) y
		where Year(y.MarFrom) < cast(@Tahun as int) + 1
		) a
		union
		--surono via anna(19.02.2014)semua orang kontrak baru dapat hak cuti setelah masa kerja 1th (dari tgl kontrak)
		select PersonnelNo, FirstName, MarFrom, JmlCuti, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai from
		(	select PersonnelNo, FirstName, MarFrom=AwalKontrakKe1, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai, EEGroup,
			JmlCuti = case Year(AwalKontrakKe1) 
							when Cast(@Tahun as Int) then 0 
							when (Cast(@Tahun as Int) - 1) then (@All - Month(AwalKontrakKe1) + 1)
							else @All end,
			LamaKerja,LamaKerjaKontrakKe1,LamaKontrakKe1,AwalKontrakKe1,AkhirKontrakKe1
			from 
			(	select PersonnelNo, FirstName, MarFrom,
				CutiPakai , JmlCuti, JmlCutiBersama ,
				EEGroup,LamaKerja,LamaKerjaKontrakKe1,LamaKontrakKe1,AwalKontrakKe1,AkhirKontrakKe1
				from #trCuti with(nolock) 
				where EEGroup = ('KTRK') 
			) y
			where Year(y.MarFrom) < cast(@Tahun as int) + 1
		) a
	

	If @St10 in ('Offline')
		select PersonnelNo, FirstName, MarFrom, JmlCuti, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai from
		(	select PersonnelNo, FirstName, MarFrom, JmlCuti = case Year(MarFrom) 
							when Cast(@Tahun as Int) then 0 
							when (Cast(@Tahun as Int) - 1) then (@All - Month(MarFrom) + 1)
							else @All end,
			 JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai from
			(	select PersonnelNo, FirstName, MarFrom,
					CutiPakai, JmlCuti, JmlCutiBersama
				from #trCuti with(nolock)
				where EEGroup = ('KRYW') 
			) y
			where Year(y.MarFrom) < cast(@Tahun as int) + 1
			) a

		Union
		select PersonnelNo, FirstName, MarFrom, JmlCuti, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai from
		(	select PersonnelNo, FirstName, MarFrom, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai, EEGroup,
			JmlCuti = case Year(AwalKontrakKe1) 
							when Cast(@Tahun as Int) then 0 
							when (Cast(@Tahun as Int) - 1) then (@All - Month(AwalKontrakKe1) + 1)
							else @All end,
			LamaKerja,LamaKerjaKontrakKe1,LamaKontrakKe1,AwalKontrakKe1,AkhirKontrakKe1
			from 
			(	select PersonnelNo, FirstName , MarFrom,
				CutiPakai , JmlCuti , JmlCutiBersama ,
				EEGroup,LamaKerja,LamaKerjaKontrakKe1,LamaKontrakKe1,AwalKontrakKe1,AkhirKontrakKe1
				from #trCuti with(nolock)
				where EEGroup = ('KTRK') 
			) y
			where Year(y.MarFrom) < cast(@Tahun as int) + 1
		) a
	
	
END



/*
exec spPAValidasiCuti20 '0001','1001','2016'
33127



declare @All as int,@Pub as int,@Comp as varchar(4),@Plant as varchar(4),@Tahun as varchar(4)
set @All=12; set @Pub=0; set @comp='0002'; set @Plant='2001'; set @Tahun='2014'
select PersonnelNo, FirstName, MarFrom, JmlCuti, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai,
	EEGroup,AwalKontrakKe1,AkhirKontrakKe1,LamaKerja,LamaKerjaKontrakKe1,LamaKontrakKe1 
from(	select PersonnelNo, FirstName, MarFrom, JmlCutiBersama, CutiPakai, SisaCuti = JmlCuti - JmlCutiBersama - CutiPakai, EEGroup,
		JmlCuti = case 	when (LamaKontrakKe1<=0) then 0
						when (LamaKerjaKontrakKe1 <= LamaKontrakKe1 ) then 0 
						when (LamaKerjaKontrakKe1 > LamaKontrakKe1 ) and (datediff(month, AwalKontrakKe1,getdate()) <= 12 ) then (@All - LamaKontrakKe1 + 1)
						else @All end,
		LamaKerja,LamaKerjaKontrakKe1,LamaKontrakKe1,AwalKontrakKe1,AkhirKontrakKe1
		from 
		(	select t1.PersonnelNo, FirstName = dbo.fcGetMixedSentences(t1.FirstName), t1.MarFrom,
			CutiPakai = isNull(f1.Qty,0), JmlCuti = @All, JmlCutiBersama = @Pub,
			t1.EEGroup,LamaKerja=datediff(month, MarFrom,getdate()),LamaKerjaKontrakKe1=datediff(month, f2.AwalKontrakKe1,getdate()),f2.LamaKontrakKe1,f2.AwalKontrakKe1,f2.AkhirKontrakKe1
			from PAPersonalData t1 with(nolock) outer apply fcGetJumlahCuti(t1.PersonnelNo,@Tahun) f1 
			outer apply fcGetJumlahCutiKontrak(t1.PersonnelNo) f2
			where t1.Comp = @Comp and t1.PA = @Plant and t1.Status = 1 and t1.PersonnelNo not like 'A%'
			and t1.EEGroup = ('KTRK') and t1.PersonnelStatus Not In ('Leaving','Retired')
		) y
		where Year(y.MarFrom) < cast(@Tahun as int) + 1
	) a
*/












































