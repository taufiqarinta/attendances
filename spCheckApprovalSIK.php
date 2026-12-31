USE [dbHRDprd]
GO
/****** Object:  StoredProcedure [dbo].[spCheckApprovalSIK]    Script Date: 16/12/2026 13.28.39 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
ALTER PROCEDURE [dbo].[spCheckApprovalSIK]
(
	@nik varchar(10),
	@nik_atasan varchar(10),
	@tipe varchar(10),
	@approval varchar(10)
)
AS
BEGIN
	DECLARE @comp varchar(10)
	DECLARE @plant varchar(10)
	DECLARE @kode_jabatan varchar(10)
	DECLARE @kode_jabatan_atasan varchar(10)
	declare @groups varchar(10)

	set @groups = 'SIK';
	--yang diapprove
	select @comp = a.Comp,@plant = a.PA,@kode_jabatan = jbt.Section from PAPersonalData a 
	left join PAOrgAssignment10 jbt on jbt.personnelno = a.personnelno
	where a.status = 1 and jbt.status = 1 and a.PersonnelNo = @nik
	--yang approve
	select @kode_jabatan_atasan = a.Section from PAOrgAssignment10 a where a.PersonnelNo = @nik_atasan and a.status = 1

	DROP TABLE IF EXISTS ##get_approvalsik
	 SELECT approval_ke = ROW_NUMBER() OVER (ORDER BY @plant), kode_jabatan
		 INTO ##get_approvalsik
		FROM
		(
			select IIF(i.Apv1 = 1,IIF(ap.Apv1 != '' AND ap.Apv1 is not null,ap.Apv1,NULL),NULL) as apv1
			,IIF(i.Apv2 = 1,IIF(ap.Apv2 != '' AND ap.Apv2 is not null,ap.Apv2,NULL),NULL) as apv2
			,IIF(i.Apv3 = 1,IIF(ap.Apv3 != '' AND ap.Apv3 is not null,ap.Apv3,NULL),NULL) as apv3
			,IIF(i.Apv4 = 1,IIF(ap.Apv4 != '' AND ap.Apv4 is not null,ap.Apv4,NULL),NULL) as apv4
			,IIF(i.Apv5 = 1,IIF(ap.Apv5 != '' AND ap.Apv5 is not null,ap.Apv5,NULL),NULL) as apv5
			 from OMApprove20 i 
			left join OMApprove10 ap with(nolock) on ap.ApvGroup = i.ApvGroup and ap.Comp=i.Comp
			where i.ApvType = @tipe and i.apvgroup = @groups and ap.Comp = @comp and ap.area = @plant 
			and ap.code = @kode_jabatan
		) p
		UNPIVOT
		(
			kode_jabatan for approval_ke IN
			(apv1,apv2,apv3,apv4,apv5)
		) AS upvt 
	DROP TABLE IF EXISTS ##check_approvalsik
	select a.*,jbt.PersonnelNo as nik_approve into ##check_approvalsik from ##get_approvalsik a 
	left join PAOrgAssignment10 jbt on jbt.section = a.kode_jabatan
	where a.kode_jabatan = @kode_jabatan_atasan and a.approval_ke = @approval and jbt.status = '1'
	DROP TABLE IF EXISTS ##get_approvalsik
-- 	select * from ##check_approvalsik
END