USE [dbHRDprd]
GO
/****** Object:  UserDefinedFunction [dbo].[fcGetJumlahCuti]    Script Date: 18/12/2026 14.44.41 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO





ALTER Function [dbo].[fcGetJumlahCuti](
	@PersonnelNo varchar(20),
	@Tahun varchar(4))
Returns Table

AS
Return
(
	select x.PersonnelNo, x.Nama, x.Comp, x.PA,
		Qty = SUM(x.JmlCuti) from
	(select t1.PersonnelNo, JmlCuti = (Datediff(day,t1.ValidFrom,t1.EndDate) + 1), Nama = dbo.fcGetMixedSentences(t2.FirstName),
			t2.Comp, t2.PA
	from PAAbsences t1 inner join PAPersonalData t2 on t1.PersonnelNo = t2.PersonnelNo
	where t1.AbsenceType = '1100'
	and Convert(varchar(4),t1.ValidFrom,112) = @Tahun
	and t2.PersonnelNo = @PersonnelNo
	and t1.Status = 1
	and t2.Status = 1) x
	group by x.PersonnelNo, x.Nama, x.Comp, x.PA
)


/*
select * from fcGetJumlahCuti('11026','2010')
*/



